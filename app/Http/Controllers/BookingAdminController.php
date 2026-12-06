<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Motorcycle;
use App\Models\Notification;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingScheduler;
use App\Services\JobOrderService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Screen 6: Booking and Queue Management (UC-07, UC-08). */
class BookingAdminController extends Controller
{
    public function __construct(private BookingScheduler $scheduler, private JobOrderService $jobs) {}

    public function index(Request $request)
    {
        try {
            $date = Carbon::parse($request->query('date', today()))->toDateString();
        } catch (\Throwable) {
            $date = today()->toDateString();
        }
        $status = $request->query('status');

        $bookings = Booking::with(['customer', 'motorcycle', 'service', 'jobOrder.mechanic'])
            ->whereDate('booking_date', $date)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('time_slot')->orderBy('queue_number')->get();

        return view('admin.bookings', [
            'date' => $date,
            'status' => $status,
            'bookings' => $bookings,
            'slots' => $this->scheduler->slotsFor($date),
            'services' => Service::where('is_active', true)->orderBy('service_name')->get(),
            'mechanics' => User::where('role', 'Mechanic')->where('is_active', true)->orderBy('full_name')->get(),
            'plates' => Motorcycle::with('owner')->orderBy('plate_number')->get(),
            'suggested' => $this->jobs->leastBusyMechanic(),
        ]);
    }

    /**
     * Add a walk-in to today's digital queue. A known plate uses the
     * existing record; a new plate creates the customer and motorcycle.
     */
    public function walkIn(Request $request)
    {
        $request->merge(['plate_number' => strtoupper(trim((string) $request->input('plate_number')))]);
        $moto = Motorcycle::where('plate_number', $request->input('plate_number'))->first();

        $data = $request->validate([
            'plate_number' => ['required', 'string', 'max:20'],
            'service_id' => ['required', Rule::exists('services', 'service_id')->where('is_active', true)],
            'concern' => ['nullable', 'string', 'max:500'],
            'mechanic_id' => ['nullable', Rule::exists('users', 'user_id')->where('role', 'Mechanic')],
            'full_name' => [Rule::requiredIf(! $moto), 'nullable', 'string', 'max:120'],
            'phone' => [Rule::requiredIf(! $moto), 'nullable', 'string', 'max:30'],
            'make' => [Rule::requiredIf(! $moto), 'nullable', 'string', 'max:60'],
            'model' => [Rule::requiredIf(! $moto), 'nullable', 'string', 'max:60'],
            'current_mileage_km' => [Rule::requiredIf(! $moto), 'nullable', 'integer', 'min:0'],
        ], [
            'full_name.required' => 'New plate: enter the customer name.',
            'phone.required' => 'New plate: enter the customer mobile number.',
            'make.required' => 'New plate: enter the make.',
            'model.required' => 'New plate: enter the model.',
            'current_mileage_km.required' => 'New plate: enter the odometer reading.',
        ]);

        // Walk-ins go into the current slot, or the next open one today.
        $today = today()->toDateString();
        $current = collect($this->scheduler->slots())->filter(fn ($s) => $s <= now()->format('H:i'))->last() ?? $this->scheduler->slots()[0];
        $next = $this->scheduler->nextAvailable($today, $current);
        if (! $next || $next['date'] !== $today) {
            $hint = $next ? ' Next available: '.Carbon::parse($next['date'])->format('D, M j').' at '.Carbon::parse($next['slot'])->format('g:i A').'. Offer the customer a booking instead.' : '';
            throw ValidationException::withMessages(['plate_number' => 'All of today\'s remaining slots are full.'.$hint]);
        }

        $booking = DB::transaction(function () use ($moto, $data, $next) {
            if (! $moto) {
                $customer = User::create([
                    'full_name' => $data['full_name'],
                    'phone' => $data['phone'],
                    'password_hash' => Str::random(32), // walk-in account; admin can set an email/password later
                    'role' => 'Customer',
                ]);
                $moto = Motorcycle::create([
                    'user_id' => $customer->user_id,
                    'plate_number' => $data['plate_number'],
                    'make' => $data['make'],
                    'model' => $data['model'],
                    'current_mileage_km' => $data['current_mileage_km'],
                ]);
                AuditLog::record('walkin.customer', "{$customer->full_name}, {$moto->label()}");
            }

            $booking = $this->scheduler->book([
                'user_id' => $moto->user_id,
                'motorcycle_id' => $moto->motorcycle_id,
                'service_id' => $data['service_id'],
                'booking_date' => $next['date'],
                'time_slot' => $next['slot'],
                'concern' => $data['concern'] ?? null,
            ], 'Walk-in', 'Checked-in');

            $this->jobs->checkIn($booking, $data['mechanic_id'] ?? null);

            return $booking;
        });

        AuditLog::record('booking.walkin', "#{$booking->booking_id} {$booking->queueCode()}");

        return redirect()->route('admin.bookings')->with('success', "Walk-in added: queue number {$booking->queueCode()} ({$booking->motorcycle->plate_number}). Job order {$booking->jobOrder->code()} opened.");
    }

    public function checkIn(Request $request, Booking $booking)
    {
        $data = $request->validate(['mechanic_id' => ['nullable', Rule::exists('users', 'user_id')->where('role', 'Mechanic')]]);
        abort_unless($booking->booking_date->isToday(), 422, 'Only today\'s bookings can be checked in.');
        $job = $this->jobs->checkIn($booking, $data['mechanic_id'] ?? null);

        return back()->with('success', "{$booking->queueCode()} checked in. Job order {$job->code()} assigned to ".($job->mechanic?->full_name ?? 'no mechanic yet').'.');
    }

    public function noShow(Booking $booking)
    {
        abort_unless(in_array($booking->status, ['Pending', 'Confirmed']), 422);
        $booking->update(['status' => 'No-show']);
        Notification::send($booking->user_id, 'Booking', "You missed booking {$booking->queueCode()} on {$booking->booking_date->format('M j, Y')}. Please book a new slot.");
        AuditLog::record('booking.noshow', "#{$booking->booking_id}");

        return back()->with('success', "{$booking->queueCode()} marked as no-show.");
    }
}
