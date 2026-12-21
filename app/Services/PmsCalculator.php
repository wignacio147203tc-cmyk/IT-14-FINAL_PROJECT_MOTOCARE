<?php

namespace App\Services;

use App\Mail\PmsReminderMail;
use App\Models\MaintenanceHistory;
use App\Models\Notification;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Feature 7: Maintenance History and Automated PMS Reminders.
 * The next PMS is due every N km or M months, whichever comes first.
 */
class PmsCalculator
{
    public static function nextDue(Service $service, Carbon $serviceDate, int $mileageKm): array
    {
        return [
            'next_due_date' => $service->pms_interval_months > 0 ? $serviceDate->copy()->addMonthsNoOverflow($service->pms_interval_months)->toDateString() : null,
            'next_due_km' => $service->pms_interval_km > 0 ? $mileageKm + $service->pms_interval_km : null,
        ];
    }

    /**
     * Latest history per motorcycle + service that is due soon and not yet
     * reminded. A newer service of the same type replaces the older due date.
     */
    public function dueSoon()
    {
        $dateLimit = today()->addDays(config('motocare.reminder_days_before'));
        $kmBefore = config('motocare.reminder_km_before');

        return MaintenanceHistory::with(['motorcycle.owner', 'service'])
            ->whereNull('reminded_at')
            ->whereNotExists(function ($q) {
                $q->from('maintenance_history as newer')
                    ->whereColumn('newer.motorcycle_id', 'maintenance_history.motorcycle_id')
                    ->whereColumn('newer.service_id', 'maintenance_history.service_id')
                    ->whereColumn('newer.history_id', '>', 'maintenance_history.history_id');
            })
            ->get()
            ->filter(function (MaintenanceHistory $h) use ($dateLimit, $kmBefore) {
                $byDate = $h->next_due_date && $h->next_due_date->lte($dateLimit);
                $byKm = $h->next_due_km && $h->motorcycle->current_mileage_km >= $h->next_due_km - $kmBefore;

                return $byDate || $byKm;
            });
    }

    /** Sends in-app reminders (and email when the rider has one). Returns the count sent. */
    public function sendReminders(): int
    {
        $sent = 0;
        foreach ($this->dueSoon() as $h) {
            $moto = $h->motorcycle;
            $parts = [];
            if ($h->next_due_date) {
                $parts[] = 'on '.$h->next_due_date->format('M j, Y');
            }
            if ($h->next_due_km) {
                $parts[] = 'at '.number_format($h->next_due_km).' km';
            }
            $message = "PMS reminder: {$h->service->service_name} for {$moto->plate_number} is due "
                .implode(' or ', $parts).', whichever comes first. Book a slot in MotoCare.';

            Notification::send($moto->user_id, 'PMS Reminder', $message);

            if ($moto->owner->email) {
                try {
                    Mail::to($moto->owner->email)->send(new PmsReminderMail($h, $message));
                } catch (Throwable $e) {
                    report($e); // email is optional; the in-app reminder is already saved
                }
            }

            $h->update(['reminded_at' => now()]);
            $sent++;
        }

        return $sent;
    }
}
