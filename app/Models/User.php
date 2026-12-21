<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable; // sends the password reset email

    public const UPDATED_AT = null;

    protected $primaryKey = 'user_id';

    protected $authPasswordName = 'password_hash';

    protected $fillable = ['full_name', 'email', 'phone', 'password_hash', 'role', 'is_active'];

    protected $hidden = ['password_hash', 'remember_token'];

    protected $attributes = ['role' => 'Customer', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool { return $this->role === 'Admin'; }
    public function isMechanic(): bool { return $this->role === 'Mechanic'; }
    public function isCustomer(): bool { return $this->role === 'Customer'; }

    public function motorcycles(): HasMany { return $this->hasMany(Motorcycle::class, 'user_id'); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class, 'user_id'); }
    public function assignedJobs(): HasMany { return $this->hasMany(JobOrder::class, 'mechanic_id'); }
    public function alerts(): HasMany { return $this->hasMany(Notification::class, 'user_id'); }
}
