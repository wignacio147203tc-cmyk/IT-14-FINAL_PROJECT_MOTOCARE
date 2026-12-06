<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Feature 3: Online Booking with Automated Scheduling.
 * Checks slot capacity, blocks full slots, suggests the next free slot,
 * and prevents double booking of the same motorcycle.
 */
class BookingScheduler
{
    public function slots(): array
    {
        return config('motocare.slots');
    }

    /** Slot capacity = number of active mechanics on duty (at least 1). */
    public function capacity(): int
    {
        return max(1, User::where('role', 'Mechanic')->where('is_active', true)->count());
    }

    public function bookedCount(string $date, string $slot, ?int $ignoreBookingId = null): int
    {
        return Booking::whereDate('booking_date', $date)
            ->where('time_slot', $slot)
            ->whereIn('status', Booking::ACTIVE)
            ->when($ignoreBookingId, fn ($q) => $q->where('booking_id', '!=', $ignoreBookingId))
            ->count();
    }

    public function isPast(string $date, string $slot): bool
    {
        // A slot can still be taken until its hour has ended.
        return Carbon::parse("$date $slot")->addHour()->isPast();
    }

    /** Availability of every slot on a date, for the booking screen. */
    public function slotsFor(string $date, ?int $ignoreBookingId = null): array
    {
        $cap = $this->capacity();

        return collect($this->slots())->map(function ($slot) use ($date, $cap, $ignoreBookingId) {
            $booked = $this->bookedCount($date, $slot, $ignoreBookingId);
            $past = $this->isPast($date, $slot);

            return [
                'slot' => $slot,
                'booked' => $booked,
                'capacity' => $cap,
                'past' => $past,
                'available' => ! $past && $booked < $cap,
            ];
        })->all();
    }

    public function isAvailable(string $date, string $slot, ?int $ignoreBookingId = null): bool
    {
        return in_array($slot, $this->slots(), true)
            && ! $this->isPast($date, $slot)
            && $this->bookedCount($date, $slot, $ignoreBookingId) < $this->capacity();
    }

    /** First open slot at or after the given date/slot. */
    public function nextAvailable(string $date, ?string $fromSlot = null, ?int $ignoreBookingId = null): ?array
    {
        $day = Carbon::parse($date)->max(today());
        $limit = today()->addDays(config('motocare.booking_days_ahead'));

        while ($day->lte($limit)) {
            foreach ($this->slots() as $slot) {
                if ($fromSlot && $day->toDateString() === $date && $slot < $fromSlot) {
                    continue;
                }
                if ($this->isAvailable($day->toDateString(), $slot, $ignoreBookingId)) {
                    return ['date' => $day->toDateString(), 'slot' => $slot];
                }
            }
            $day->addDay();
        }

        return null;
    }

    public function nextQueueNumber(string $date): int
    {
        return (int) Booking::whereDate('booking_date', $date)->max('queue_number') + 1;
    }

    /**
     * Validate and create a booking. Throws a ValidationException that
     * names the next available slot when the chosen one is full.
     */
    public function book(array $data, string $source = 'Online', string $status = 'Confirmed'): Booking
    {
        return DB::transaction(function () use ($data, $source, $status) {
            $this->assertBookable($data['motorcycle_id'], $data['booking_date'], $data['time_slot']);

            return Booking::create([
                ...$data,
                'queue_number' => $this->nextQueueNumber($data['booking_date']),
                'source' => $source,
                'status' => $status,
            ]);
        });
    }

    public function reschedule(Booking $booking, string $date, string $slot): Booking
    {
        return DB::transaction(function () use ($booking, $date, $slot) {
            $this->assertBookable($booking->motorcycle_id, $date, $slot, $booking->booking_id);

            $dateChanged = $booking->booking_date->toDateString() !== $date;
            $booking->update([
                'booking_date' => $date,
                'time_slot' => $slot,
                'queue_number' => $dateChanged ? $this->nextQueueNumber($date) : $booking->queue_number,
                'status' => 'Confirmed',
            ]);

            return $booking;
        });
    }

    private function assertBookable(int $motorcycleId, string $date, string $slot, ?int $ignoreId = null): void
    {
        $duplicate = Booking::where('motorcycle_id', $motorcycleId)
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['Pending', 'Confirmed', 'Checked-in'])
            ->when($ignoreId, fn ($q) => $q->where('booking_id', '!=', $ignoreId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'booking_date' => 'This motorcycle already has an active booking on that date.',
            ]);
        }

        if (! $this->isAvailable($date, $slot, $ignoreId)) {
            $next = $this->nextAvailable($date, $slot, $ignoreId);
            $hint = $next
                ? ' Next available slot: '.Carbon::parse($next['date'])->format('D, M j').' at '.Carbon::parse($next['slot'])->format('g:i A').'.'
                : ' No open slots in the booking window.';

            throw ValidationException::withMessages([
                'time_slot' => 'That time slot is full or no longer available.'.$hint,
            ]);
        }
    }
}
