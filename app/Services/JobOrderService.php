<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\JobOrder;
use App\Models\MaintenanceHistory;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobOrderService
{
    /** Mechanic with the fewest open jobs (auto-assignment). */
    public function leastBusyMechanic(): ?User
    {
        return User::where('role', 'Mechanic')->where('is_active', true)
            ->withCount(['assignedJobs as open_jobs' => fn ($q) => $q->whereIn('status', ['Pending', 'In Progress', 'On Hold'])])
            ->orderBy('open_jobs')->orderBy('user_id')
            ->first();
    }

    /** UC-07/UC-08: check in a booking and convert it into a job order. */
    public function checkIn(Booking $booking, ?int $mechanicId = null): JobOrder
    {
        if ($booking->jobOrder) {
            return $booking->jobOrder;
        }
        if (! in_array($booking->status, ['Pending', 'Confirmed', 'Checked-in'])) {
            throw ValidationException::withMessages(['booking' => "A {$booking->status} booking cannot be checked in."]);
        }

        return DB::transaction(function () use ($booking, $mechanicId) {
            $booking->update(['status' => 'Checked-in']);
            $mechanicId ??= $this->leastBusyMechanic()?->user_id;

            $job = JobOrder::create([
                'booking_id' => $booking->booking_id,
                'motorcycle_id' => $booking->motorcycle_id,
                'mechanic_id' => $mechanicId,
                'complaint' => $booking->concern ?: $booking->service->service_name,
                'status' => 'Pending',
                'date_opened' => now(),
            ]);

            // The booked service becomes the first billable line item.
            $job->items()->create([
                'service_id' => $booking->service_id,
                'item_description' => $booking->service->service_name,
                'item_type' => 'Service',
                'quantity' => 1,
                'unit_price' => $booking->service->base_price,
            ]);

            Notification::send($booking->user_id, 'Job Update',
                "Your motorcycle {$booking->motorcycle->plate_number} is checked in. Job order {$job->code()} has been opened.");
            AuditLog::record('job.create', "{$job->code()} from booking #{$booking->booking_id}, mechanic #{$mechanicId}");

            // The check above cached "no job order" on this booking; point it at the new one.
            $booking->setRelation('jobOrder', $job);

            return $job;
        });
    }

    /**
     * Status change by a mechanic or admin. Completing a job records the
     * odometer, updates the motorcycle, and writes maintenance history
     * with the next PMS due date and mileage (Feature 7).
     */
    public function updateWork(JobOrder $job, array $data): JobOrder
    {
        if ($job->isLocked() || $job->status === 'Completed') {
            throw ValidationException::withMessages(['status' => 'This job order is already completed and can no longer be changed.']);
        }

        return DB::transaction(function () use ($job, $data) {
            $old = $job->status;
            $job->fill(collect($data)->only(['diagnosis', 'service_notes', 'mileage_at_service_km', 'status'])->all());

            if ($job->status === 'Completed') {
                $moto = $job->motorcycle;
                if ($job->mileage_at_service_km === null) {
                    throw ValidationException::withMessages(['mileage_at_service_km' => 'Record the odometer reading before completing the job.']);
                }
                if ($job->mileage_at_service_km < $moto->current_mileage_km) {
                    throw ValidationException::withMessages(['mileage_at_service_km' => "Odometer cannot be lower than the last recorded reading ({$moto->current_mileage_km} km)."]);
                }
                $job->date_completed = now();
                $job->save();

                $moto->update(['current_mileage_km' => $job->mileage_at_service_km]);
                $job->booking->update(['status' => 'Completed']);
                $this->recordHistory($job);

                Notification::send($job->booking->user_id, 'Job Update',
                    "Job {$job->code()} on {$moto->plate_number} is completed. Total due: ₱".number_format($job->computeTotal(), 2).'. Please proceed to the cashier.');
            } else {
                $job->save();
                if ($old !== $job->status) {
                    Notification::send($job->booking->user_id, 'Job Update',
                        "Job {$job->code()} on {$job->motorcycle->plate_number} is now {$job->status}.");
                }
            }

            if ($old !== $job->status) {
                AuditLog::record('job.status', "{$job->code()}: {$old} → {$job->status}");
            }

            return $job;
        });
    }

    public function recordHistory(JobOrder $job): void
    {
        $serviceIds = $job->items->pluck('service_id')->push($job->booking->service_id)->filter()->unique();
        $date = Carbon::parse($job->date_completed ?? now());

        foreach (Service::whereIn('service_id', $serviceIds)->get() as $service) {
            MaintenanceHistory::create([
                'motorcycle_id' => $job->motorcycle_id,
                'job_order_id' => $job->job_order_id,
                'service_id' => $service->service_id,
                'service_date' => $date->toDateString(),
                'mileage_km' => $job->mileage_at_service_km,
                ...PmsCalculator::nextDue($service, $date, (int) $job->mileage_at_service_km),
            ]);
        }
    }

    /** Feature 8: compute the bill, record payment, release the motorcycle. */
    public function pay(JobOrder $job, string $method, int $cashierId): Payment
    {
        if ($job->payment) {
            throw ValidationException::withMessages(['payment_method' => 'This job order is already paid.']);
        }
        if ($job->status !== 'Completed') {
            throw ValidationException::withMessages(['payment_method' => 'Only completed job orders can be billed.']);
        }

        return DB::transaction(function () use ($job, $method, $cashierId) {
            $job->load('items');
            $payment = Payment::create([
                'job_order_id' => $job->job_order_id,
                'total_amount' => $job->computeTotal(),
                'payment_method' => $method,
                'payment_status' => 'Paid',
                'paid_at' => now(),
                'received_by' => $cashierId,
            ]);
            $job->update(['status' => 'Released']);

            Notification::send($job->booking->user_id, 'Job Update',
                "Payment of ₱".number_format($payment->total_amount, 2)." received for {$job->code()}. Receipt {$payment->receiptNo()}. Thank you!");
            AuditLog::record('payment.create', "{$payment->receiptNo()} for {$job->code()}: ₱{$payment->total_amount} via {$method}");

            return $payment;
        });
    }
}
