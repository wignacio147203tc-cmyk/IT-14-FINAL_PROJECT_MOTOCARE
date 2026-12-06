<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceHistory extends Model
{
    public $timestamps = false;

    protected $table = 'maintenance_history';

    protected $primaryKey = 'history_id';

    protected $fillable = ['motorcycle_id', 'job_order_id', 'service_id', 'service_date', 'mileage_km', 'next_due_date', 'next_due_km', 'reminded_at'];

    protected function casts(): array
    {
        return ['service_date' => 'date', 'next_due_date' => 'date', 'reminded_at' => 'datetime'];
    }

    public function motorcycle(): BelongsTo { return $this->belongsTo(Motorcycle::class, 'motorcycle_id'); }
    public function jobOrder(): BelongsTo { return $this->belongsTo(JobOrder::class, 'job_order_id'); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class, 'service_id'); }

    /** Due if the date has passed or the odometer reached the due mileage. */
    public function isOverdue(?int $currentKm = null): bool
    {
        $currentKm ??= $this->motorcycle?->current_mileage_km;

        return ($this->next_due_date && $this->next_due_date->isPast())
            || ($this->next_due_km && $currentKm >= $this->next_due_km);
    }
}
