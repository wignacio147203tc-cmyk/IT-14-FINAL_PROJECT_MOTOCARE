<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'payment_id';

    protected $fillable = ['job_order_id', 'total_amount', 'payment_method', 'payment_status', 'paid_at', 'received_by'];

    protected function casts(): array
    {
        return ['total_amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function jobOrder(): BelongsTo { return $this->belongsTo(JobOrder::class, 'job_order_id'); }
    public function cashier(): BelongsTo { return $this->belongsTo(User::class, 'received_by'); }

    public function receiptNo(): string
    {
        return 'OR-'.str_pad($this->payment_id, 6, '0', STR_PAD_LEFT);
    }
}
