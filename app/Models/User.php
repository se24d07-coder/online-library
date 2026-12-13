<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    public const MEMBER = 'member';
    public const STAFF = 'staff';
    public const MANAGER = 'manager';

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(MemberProfile::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function isMember(): bool
    {
        return $this->role === self::MEMBER;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [self::STAFF, self::MANAGER], true);
    }

    public function isManager(): bool
    {
        return $this->role === self::MANAGER;
    }

    /** Виртуал дансны үлдэгдэл — гүйлгээнүүдийн нийлбэр. */
    public function balance(): int
    {
        return (int) $this->transactions()->sum('amount');
    }

    /** Гишүүний бүх түрээс (захиалгаар дамжин). */
    public function rentals()
    {
        return Rental::whereHas('reservation', fn ($q) => $q->where('user_id', $this->id));
    }

    public function fullName(): string
    {
        return trim(($this->profile?->last_name ? mb_substr($this->profile->last_name, 0, 1) . '. ' : '') . $this->name);
    }
}
