<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'avatar',
        'role',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
        ];
    }

    // ===== Role helpers =====
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    // ===== Relationships =====
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function processedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'admin_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    // Hanya izinkan token dengan ability sesuai role
    public function createTokenWithRole(string $deviceName = 'api'): string
    {
        $abilities = $this->isAdmin()
            ? ['admin', 'user']
            : ['user'];

        return $this->createToken($deviceName, $abilities)->plainTextToken;
    }
}
