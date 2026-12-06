<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobOrder extends Model
{
    public $timestamps = false;

    public const STATUSES = ['Pending', 'In Progress', 'On Hold', 'Completed', 'Released'];
    public const MECHANIC_STATUSES = ['Pending', 'In Progress', 'On Hold', 'Completed'];

    protected $primaryKey = 'job_order_id';

    protected $fillable = ['booking_id', 'motorcycle_id', 'mechanic_id', 'complaint', 'diagnosis', 'service_notes', 'labor_cost', 'mileage_at_service_km', 'status', 'date_opened', 'date_completed'];

    protected function casts(): array
    {
        return ['labor_cost' => 'decimal:2', 'date_opened' => 'datetime', 'date_completed' => 'datetime'];
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class, 'booking_id'); }
    public function motorcycle(): BelongsTo { return $this->belongsTo(Motorcycle::class, 'motorcycle_id'); }
    public function mechanic(): BelongsTo { return $this->belongsTo(User::class, 'mechanic_id'); }
    public function items(): HasMany { return $this->hasMany(JobOrderItem::class, 'job_order_id'); }
    public function payment(): HasOne { return $this->hasOne(Payment::class, 'job_order_id'); }

    public function itemsTotal(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->quantity * $i->unit_price);
    }

    /** Bill total = labor_cost + Σ(quantity × unit_price)  (Section 8.2, payments) */
    public function computeTotal(): float
    {
        return round((float) $this->labor_cost + $this->itemsTotal(), 2);
    }

    public function isLocked(): bool
    {
        return $this->payment !== null || $this->status === 'Released';
    }

    public function code(): string
    {
        return 'JO-'.str_pad($this->job_order_id, 5, '0', STR_PAD_LEFT);
    }
}
