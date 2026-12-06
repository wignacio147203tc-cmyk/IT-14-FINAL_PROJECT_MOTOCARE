<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobOrderItem extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'item_id';

    protected $fillable = ['job_order_id', 'service_id', 'item_description', 'item_type', 'quantity', 'unit_price'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2'];
    }

    public function jobOrder(): BelongsTo { return $this->belongsTo(JobOrder::class, 'job_order_id'); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class, 'service_id'); }

    public function lineTotal(): float
    {
        return $this->quantity * (float) $this->unit_price;
    }
}
