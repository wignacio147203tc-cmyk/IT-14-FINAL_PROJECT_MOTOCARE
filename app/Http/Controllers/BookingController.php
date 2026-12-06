<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Motorcycle;
use App\Models\Notification;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingScheduler;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Screen 5: Book a Service (UC-03, UC-04, UC-05). */
class BookingController extends Controller
{
    public function __construct(private BookingScheduler $scheduler) {}

    public function index(Request $request)
    {
        $bookings = $request->user()->bookings()->with(['service', 'motorcycle', 'jobOrder.payment'])
            ->orderByDesc('booking_date')->orderByDesc('time_slot')->paginate(15);

        return view('bookings.index', compact('bookings'));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $customers = $user->isAdmin() ? User::where('role', 'Customer')->where('is_active', true)->orderBy('full_name')->get() : collect();
        $customerId = $user->isAdmin() ? $request->integer('user_id') ?: null : $user->user_id;
        $motorcycles = $customerId ? Motorcycle::where('user_id', $customerId)->orderBy('plate_number')->get() : collect();

        if ($user->isCustomer() && $motorcycles->isEmpty()) {
            return redirect()->route('motorcycles.create', ['back' => route('bookings.create')])
                ->with('warning', 'Add your motorcycle first, then book a service.');
        }

        $date = $this->pickDate($request->query('date'));

        return view('bookings.create', [
            'customers' => $customers,
            'customerId' => $customerId,
            'motorcycles' => $motorcycles,
            'services' => Service::where('is_active', true)->orderBy('category')->orderBy('service_name')->get(),
            'date' => $date,
            'slots' => $this->scheduler->slotsFor($date),
            'next' => $this->scheduler->nextAvailable($date),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateBooking($request);
        $booking = $this->scheduler->book($data);

        Notification::send($booking->user_id, 'Booking',
            "Booking confirmed: {$booking->service->service_name} on {$booking->booking_date->format('M j, Y')} at "
            .Carbon::parse($booking->time_slot)->format('g:i A').". Your queue number is {$booking->queueCode()}.");
        AuditLog::record('booking.create', "#{$booking->booking_id} {$booking->queueCode()} {$booking->booking_date->toDateString()} {$booking->time_slot}");

        return redirect()->route($request->user()->isAdmin() ? 'admin.bookings' : 'bookings.index', ['date' => $booking->booking_date->toDateString()])
            ->with('success', "Booked! Queue number {$booking->queueCode()} on {$booking->booking_date->format('D, M j')} at ".Carbon::parse($booking->time_slot)->format('g:i A').'.');
    }

    public function edit(Request $request, Booking $booking)
    {
        $this->authorizeChange($request, $booking);
        $date = $this->pickDate($request->query('date', $booking->booking_date->toDateString()));

        return view('bookings.reschedule', [
            'booking' => $booking,
            'date' => $date,
            'slots' => $this->scheduler->slotsFor($date, $booking->booking_id),
        ]);
    }

    public function update(Request $request, Booking $booking)
    {
        $this->authorizeChange($request, $booking);
        $data = $request->validate([
            'booking_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(config('motocare.booking_days_ahead'))->toDateString()],
            'time_slot' => ['required', Rule::in($this->scheduler->slots())],
        ]);

        $this->scheduler->reschedule($booking, $data['booking_date'], $data['time_slot']);
        Notification::send($booking->user_id, 'Booking', "Booking {$booking->queueCode()} moved to {$booking->booking_date->format('M j, Y')} at ".Carbon::parse($booking->time_slot)->format('g:i A').'.');
        AuditLog::record('booking.reschedule', "#{$booking->booking_id} → {$data['booking_date']} {$data['time_slot']}");

        return redirect()->route($request->user()->isAdmin() ? 'admin.bookings' : 'bookings.index', ['date' => $data['booking_date']])
            ->with('success', 'Booking rescheduled.');
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->authorizeChange($request, $booking);
        $booking->update(['status' => 'Cancelled']);
        Notification::send($booking->user_id, 'Booking', "Booking {$booking->queueCode()} on {$booking->booking_date->format('M j, Y')} was cancelled.");
        AuditLog::record('booking.cancel', "#{$booking->booking_id}");

        return back()->with('success', 'Booking cancelled.');
    }

    private function authorizeChange(Request $request, Booking $booking): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $booking->user_id === $user->user_id, 403);

        $changeable = $user->isAdmin() ? in_array($booking->status, ['Pending', 'Confirmed']) : $booking->canBeChangedByCustomer();
        abort_unless($changeable, 422, 'This booking can no longer be changed.');
    }

    private function pickDate(?string $date): string
    {
        try {
            $d = Carbon::parse($date ?? today());
        } catch (\Throwable) {
            $d = today();
        }

        return $d->max(today())->min(today()->addDays(config('motocare.booking_days_ahead')))->toDateString();
    }

    private function validateBooking(Request $request): array
    {
        $user = $request->user();
        $data = $request->validate([
            'user_id' => [Rule::requiredIf($user->isAdmin()), 'nullable', Rule::exists('users', 'user_id')->where('role', 'Customer')],
            'motorcycle_id' => ['required', 'integer'],
            'service_id' => ['required', Rule::exists('services', 'service_id')->where('is_active', true)],
            'booking_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(config('motocare.booking_days_ahead'))->toDateString()],
            'time_slot' => ['required', Rule::in($this->scheduler->slots())],
            'concern' => ['nullable', 'string', 'max:500'],
        ], ['time_slot.required' => 'Pick an available time slot.']);

        $data['user_id'] = $user->isAdmin() ? (int) $data['user_id'] : $user->user_id;

        // The motorcycle must belong to the customer being booked.
        abort_unless(Motorcycle::where('motorcycle_id', $data['motorcycle_id'])->where('user_id', $data['user_id'])->exists(), 422, 'That motorcycle does not belong to this customer.');

        return $data;
    }
}
