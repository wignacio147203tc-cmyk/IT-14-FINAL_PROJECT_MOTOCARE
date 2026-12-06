<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $primaryKey = 'log_id';

    protected $fillable = ['user_id', 'action', 'details', 'ip_address'];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }

    /** Record a critical action by the signed-in user. */
    public static function record(string $action, ?string $details = null): void
    {
        self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'details' => $details ? mb_substr($details, 0, 500) : null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
