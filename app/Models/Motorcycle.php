<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Motorcycle extends Model
{
    public const UPDATED_AT = null;

    protected $primaryKey = 'motorcycle_id';

    protected $fillable = ['user_id', 'plate_number', 'make', 'model', 'year', 'current_mileage_km'];

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class, 'motorcycle_id'); }
    public function jobOrders(): HasMany { return $this->hasMany(JobOrder::class, 'motorcycle_id'); }
    public function history(): HasMany { return $this->hasMany(MaintenanceHistory::class, 'motorcycle_id'); }

    public function label(): string
    {
        return "{$this->plate_number} · {$this->make} {$this->model}";
    }

    /** Latest history record per PMS service: the "next due" list for this motorcycle. */
    public function nextPmsDue()
    {
        return $this->history()->with('service')
            ->where(fn ($q) => $q->whereNotNull('next_due_date')->orWhereNotNull('next_due_km'))
            ->orderByDesc('service_date')->orderByDesc('history_id')
            ->get()->unique('service_id')->values();
    }
}
