<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Feature 4: Digital Queue Management and Live Status Tracking.
 * Estimated wait = total service duration of everyone ahead,
 * shared across the mechanics on duty.
 */
class QueueService
{
    public function __construct(private BookingScheduler $scheduler) {}

    /**
     * Today's queue: entries being served first, then the waiting line
     * ordered by slot, checked-in before not-yet-arrived, then queue number.
     *
     * @return Collection<int, array{booking: Booking, state: string, position: ?int, wait_min: int, eta: Carbon}>
     */
    public function today(): Collection
    {
        $bookings = Booking::with(['service', 'motorcycle', 'customer', 'jobOrder.mechanic'])
            ->whereDate('booking_date', today())
            ->whereIn('status', ['Confirmed', 'Pending', 'Checked-in'])
            ->get()
            ->reject(fn ($b) => in_array($b->jobOrder?->status, ['Completed', 'Released']));

        $serving = $bookings->filter(fn ($b) => $b->jobOrder?->status === 'In Progress')
            ->sortBy('queue_number');
        $waiting = $bookings->diff($serving)
            ->sortBy(fn ($b) => [$b->time_slot, $b->status === 'Checked-in' ? 0 : 1, $b->queue_number]);

        $mechanics = $this->scheduler->capacity();
        $now = now();
        // Jobs in progress are assumed half done.
        $aheadMinutes = $serving->sum(fn ($b) => $b->service->est_duration_min / 2);

        $rows = collect();
        foreach ($serving as $b) {
            $rows->push(['booking' => $b, 'state' => 'Now serving', 'position' => null, 'wait_min' => 0, 'eta' => $now]);
        }

        $position = 0;
        foreach ($waiting as $b) {
            $position++;
            $wait = (int) ceil($aheadMinutes / $mechanics);
            $eta = $now->copy()->addMinutes($wait)
                ->max(Carbon::parse($b->booking_date->toDateString().' '.$b->time_slot));
            $rows->push([
                'booking' => $b,
                'state' => $b->status === 'Checked-in' ? ($b->jobOrder?->status === 'On Hold' ? 'On hold' : 'Waiting') : 'Not yet arrived',
                'position' => $position,
                'wait_min' => (int) max(0, $now->diffInMinutes($eta, false)),
                'eta' => $eta,
            ]);
            $aheadMinutes += $b->service->est_duration_min;
        }

        return $rows;
    }

    public function forBooking(Booking $booking): ?array
    {
        return $this->today()->first(fn ($r) => $r['booking']->booking_id === $booking->booking_id);
    }
}
