<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'nik',
        'email',
        'phone',
        'password',
        'pin',
        'account_number',
        'balance',
        'role',
        'profile_image',
        'is_active',
        'is_pin_enabled',
        'is_password_enabled',
        'is_notifications_enabled',
        'firebase_uid',
        'fcm_token',
    ];

    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'balance' => 'float',
        'is_active' => 'boolean',
        'is_pin_enabled' => 'boolean',
        'is_password_enabled' => 'boolean',
        'is_notifications_enabled' => 'boolean',
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class)->orderByDesc('transacted_at');
    }

    public function appNotifications()
    {
        return $this->hasMany(AppNotification::class)->orderByDesc('sent_at');
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class)->orderByDesc('created_at');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public static function deriveAccountNumber(string $name, ?string $phone = null): string
    {
        $lower = strtolower(trim($name));
        if (str_contains($lower, 'nadia')) {
            return '5678901234';
        }
        if (str_contains($lower, 'arista')) {
            return '1234567890';
        }
        if (str_contains($lower, 'salis')) {
            return '9012345678';
        }
        if (str_contains($lower, 'raffi')) {
            return '112233445';
        }

        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (!empty($digits)) {
            return $digits;
        }

        return (string) random_int(1000000000, 9999999999);
    }

    /**
     * Verifikasi PIN transaksi di sisi server (constant-time compare).
     */
    public function checkPin(?string $pin): bool
    {
        if ($pin === null || $pin === '' || $this->pin === null) {
            return false;
        }

        return hash_equals((string) $this->pin, (string) $pin);
    }

    /**
     * Representasi akun untuk aplikasi Flutter.
     * Password & PIN TIDAK PERNAH dikirim melalui API.
     */
    public function toFlutterArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'nik' => $this->nik ?? '',
            'email' => $this->email,
            'phone' => $this->phone ?? '',
            'hasPin' => !empty($this->pin),
            'hasPassword' => !empty($this->password),
            'accountNumber' => $this->account_number,
            'balance' => (float) $this->balance,
            'role' => $this->role,
            'isActive' => (bool) $this->is_active,
            'isPinEnabled' => (bool) $this->is_pin_enabled,
            'isPasswordEnabled' => (bool) $this->is_password_enabled,
            'isNotificationsEnabled' => (bool) $this->is_notifications_enabled,
        ];
    }
}
