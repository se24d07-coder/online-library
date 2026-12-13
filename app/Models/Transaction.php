<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    public const LABELS = [
        'bonus' => 'Урамшуулал (баталгаажуулалт)',
        'deposit' => 'Цэнэглэлт',
        'rent_fee' => 'Түрээсийн төлбөр',
        'fine' => 'Торгууль',
    ];

    protected $fillable = ['user_id', 'type', 'amount', 'rental_id', 'created_by', 'description'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::LABELS[$this->type] ?? $this->type;
    }
}
