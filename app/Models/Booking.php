<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    public const UPDATED_AT = null;

    /** Statuses that still occupy a slot. */
    public const ACTIVE = ['Pending', 'Confirmed', 'Checked-in', 'Completed'];

    protected $primaryKey = 'booking_id';

    protected $fillable = ['user_id', 'motorcycle_id', 'service_id', 'booking_date', 'time_slot', 'queue_number', 'status', 'source', 'concern'];

    protected function casts(): array
    {
        return ['booking_date' => 'date'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function motorcycle(): BelongsTo { return $this->belongsTo(Motorcycle::class, 'motorcycle_id'); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class, 'service_id'); }
    public function jobOrder(): HasOne { return $this->hasOne(JobOrder::class, 'booking_id'); }

    public function canBeChangedByCustomer(): bool
    {
        return in_array($this->status, ['Pending', 'Confirmed'])
            && $this->booking_date->copy()->setTimeFromTimeString($this->time_slot)->isFuture();
    }

    public function queueCode(): string
    {
        return ($this->source === 'Walk-in' ? 'W' : 'B').'-'.str_pad($this->queue_number, 3, '0', STR_PAD_LEFT);
    }
}
