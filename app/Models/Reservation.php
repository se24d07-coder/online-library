<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    public const PENDING = 'pending';
    public const COLLECTED = 'collected';
    public const EXPIRED = 'expired';
    public const CANCELLED = 'cancelled';

    public const LABELS = [
        'pending' => 'Хүлээгдэж буй',
        'collected' => 'Авсан',
        'expired' => 'Хугацаа дууссан',
        'cancelled' => 'Цуцалсан',
    ];

    protected $fillable = ['code', 'user_id', 'book_copy_id', 'status', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function rental(): HasOne
    {
        return $this->hasOne(Rental::class);
    }

    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }
}
