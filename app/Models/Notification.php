<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'notification_id';

    protected $fillable = ['user_id', 'type', 'message', 'is_read', 'sent_at'];

    protected function casts(): array
    {
        return ['is_read' => 'boolean', 'sent_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }

    public static function send(int $userId, string $type, string $message): self
    {
        return self::create(['user_id' => $userId, 'type' => $type, 'message' => $message, 'sent_at' => now()]);
    }
}
