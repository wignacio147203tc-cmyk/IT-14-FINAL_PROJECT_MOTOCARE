<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'service_id';

    protected $fillable = ['service_name', 'category', 'base_price', 'est_duration_min', 'pms_interval_km', 'pms_interval_months', 'is_active'];

    protected function casts(): array
    {
        return ['base_price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function hasPmsInterval(): bool
    {
        return $this->pms_interval_km > 0 || $this->pms_interval_months > 0;
    }
}
