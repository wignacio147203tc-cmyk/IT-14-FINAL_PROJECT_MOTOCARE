<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\JobOrderItem;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Screen 15: sales and service reports (UC-16). */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        try {
            $from = Carbon::parse($request->query('from', now()->startOfMonth()))->startOfDay();
            $to = Carbon::parse($request->query('to', today()))->endOfDay();
        } catch (\Throwable) {
            [$from, $to] = [now()->startOfMonth(), now()->endOfDay()];
        }
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $payments = Payment::with(['jobOrder.motorcycle.owner', 'jobOrder.booking.service'])
            ->where('payment_status', 'Paid')->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get();

        $daily = $payments->groupBy(fn ($p) => $p->paid_at->toDateString())
            ->map(fn ($g) => ['count' => $g->count(), 'total' => $g->sum('total_amount')]);

        $paidJobIds = $payments->pluck('job_order_id');
        $items = JobOrderItem::whereIn('job_order_id', $paidJobIds)->get();

        $byService = Booking::with('service')
            ->whereHas('jobOrder', fn ($q) => $q->whereIn('job_order_id', $paidJobIds))->get()
            ->groupBy('service.service_name')
            ->map(fn ($g) => $g->count())->sortDesc();

        $bookings = Booking::whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])->get();

        return view('reports.index', [
            'from' => $from, 'to' => $to,
            'payments' => $payments,
            'daily' => $daily,
            'byService' => $byService,
            'byMethod' => $payments->groupBy('payment_method')->map(fn ($g) => $g->sum('total_amount')),
            'byType' => $items->groupBy('item_type')->map(fn ($g) => $g->sum(fn ($i) => $i->lineTotal())),
            'labor' => $payments->sum(fn ($p) => $p->jobOrder->labor_cost),
            'bookingStats' => [
                'total' => $bookings->count(),
                'online' => $bookings->where('source', 'Online')->count(),
                'walkin' => $bookings->where('source', 'Walk-in')->count(),
                'noshow' => $bookings->where('status', 'No-show')->count(),
                'cancelled' => $bookings->where('status', 'Cancelled')->count(),
            ],
        ]);
    }
}
