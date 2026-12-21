<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\JobOrder;
use App\Models\MaintenanceHistory;
use App\Models\Payment;
use App\Services\PmsCalculator;
use App\Services\QueueService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, QueueService $queue)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return view('dashboard.admin', [
                'todayBookings' => Booking::whereDate('booking_date', today())->whereNotIn('status', ['Cancelled'])->count(),
                'activeJobs' => JobOrder::whereIn('status', ['Pending', 'In Progress', 'On Hold'])->count(),
                'awaitingPayment' => JobOrder::where('status', 'Completed')->count(),
                'salesToday' => Payment::where('payment_status', 'Paid')->whereDate('paid_at', today())->sum('total_amount'),
                'salesMonth' => Payment::where('payment_status', 'Paid')->whereBetween('paid_at', [now()->startOfMonth(), now()])->sum('total_amount'),
                'queue' => $queue->today()->take(8),
                'jobs' => JobOrder::with(['motorcycle', 'mechanic', 'booking.service'])->whereIn('status', ['Pending', 'In Progress', 'On Hold', 'Completed'])->latest('date_opened')->take(8)->get(),
                'pmsDue' => $this->upcomingPms(),
                'salesWeek' => $this->salesLastSevenDays(),
                'topServices' => Booking::with('service')
                    ->whereHas('jobOrder.payment', fn ($q) => $q->where('payment_status', 'Paid')->whereBetween('paid_at', [now()->startOfMonth(), now()]))
                    ->get()->groupBy('service.service_name')->map->count()->sortDesc()->take(5),
                'mechanicLoad' => \App\Models\User::where('role', 'Mechanic')->where('is_active', true)
                    ->withCount(['assignedJobs as open_jobs' => fn ($q) => $q->whereIn('status', ['Pending', 'In Progress', 'On Hold'])])->get(),
            ]);
        }

        if ($user->isMechanic()) {
            return view('dashboard.mechanic', [
                'jobs' => $user->assignedJobs()->with(['motorcycle', 'booking.service', 'booking.customer'])
                    ->whereIn('status', ['Pending', 'In Progress', 'On Hold'])->orderBy('date_opened')->get(),
                'doneToday' => $user->assignedJobs()->whereDate('date_completed', today())->count(),
                'queue' => $queue->today(),
            ]);
        }

        $motorcycles = $user->motorcycles()->get();
        $upcoming = $user->bookings()->with(['service', 'motorcycle', 'jobOrder'])
            ->whereIn('status', ['Pending', 'Confirmed', 'Checked-in'])
            ->whereDate('booking_date', '>=', today())
            ->orderBy('booking_date')->orderBy('time_slot')->get();
        $queueRows = $queue->today()->keyBy(fn ($r) => $r['booking']->booking_id);

        return view('dashboard.customer', [
            'motorcycles' => $motorcycles,
            'upcoming' => $upcoming,
            'queueRows' => $queueRows,
            'pmsDue' => $motorcycles->flatMap(fn ($m) => $m->nextPmsDue()->each(fn ($h) => $h->setRelation('motorcycle', $m))),
            'alerts' => $user->alerts()->latest('sent_at')->take(5)->get(),
            'unpaid' => JobOrder::with('motorcycle')->whereIn('motorcycle_id', $motorcycles->pluck('motorcycle_id'))->where('status', 'Completed')->get(),
        ]);
    }

    /** Sends the PMS reminders that are due now (in-app, plus email when the rider has one). */
    public function sendPmsReminders(PmsCalculator $pms)
    {
        $sent = $pms->sendReminders();
        AuditLog::record('pms.remind', "{$sent} reminder(s) sent");

        return back()->with('success', $sent
            ? "Sent {$sent} PMS reminder(s) to riders."
            : 'No PMS reminders are due right now. Riders are reminded once, 7 days or 300 km before their PMS.');
    }

    /** Paid sales for each of the last 7 days, oldest first (days without sales show ₱0). */
    private function salesLastSevenDays(): array
    {
        $start = today()->subDays(6);
        $totals = Payment::where('payment_status', 'Paid')->where('paid_at', '>=', $start)->get()
            ->groupBy(fn ($p) => $p->paid_at->toDateString())->map->sum('total_amount');

        return collect(range(0, 6))->mapWithKeys(function ($i) use ($start, $totals) {
            $day = $start->copy()->addDays($i)->toDateString();

            return [$day => (float) ($totals[$day] ?? 0)];
        })->all();
    }

    /** PMS due in the next 14 days or within 500 km (latest record per motorcycle + service). */
    private function upcomingPms()
    {
        return MaintenanceHistory::with(['motorcycle.owner', 'service'])
            ->whereNotExists(fn ($q) => $q->from('maintenance_history as newer')
                ->whereColumn('newer.motorcycle_id', 'maintenance_history.motorcycle_id')
                ->whereColumn('newer.service_id', 'maintenance_history.service_id')
                ->whereColumn('newer.history_id', '>', 'maintenance_history.history_id'))
            ->get()
            ->filter(fn ($h) => ($h->next_due_date && $h->next_due_date->lte(today()->addDays(14)))
                || ($h->next_due_km && $h->motorcycle->current_mileage_km >= $h->next_due_km - 500))
            ->sortBy('next_due_date')->take(8);
    }
}
