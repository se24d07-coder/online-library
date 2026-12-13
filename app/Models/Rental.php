<?php

namespace App\Models;

use App\Services\LibraryService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rental extends Model
{
    protected $fillable = ['reservation_id', 'issued_by', 'received_by', 'issued_at', 'due_at', 'returned_at', 'fine_amount'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function extensionRequest(): HasOne
    {
        return $this->hasOne(ExtensionRequest::class);
    }

    public function isActive(): bool
    {
        return $this->returned_at === null;
    }

    public function isOverdue(): bool
    {
        return $this->isActive() && now()->greaterThan($this->due_at);
    }

    /**
     * Хоцорсон өдрийн тоо — хуанлийн өдрөөр тоолно.
     * Хугацаа өнгөрсөн бол хамгийн багадаа 1 өдөр.
     */
    public function lateDays($at = null): int
    {
        $at = $at ?? $this->returned_at ?? now();
        if ($at->lessThanOrEqualTo($this->due_at)) {
            return 0;
        }
        $days = (int) round(abs($this->due_at->copy()->startOfDay()->diffInDays($at->copy()->startOfDay(), true)));

        return max(1, $days);
    }

    public function estimatedFine(): int
    {
        return $this->lateDays() * LibraryService::FINE_PER_DAY;
    }
}
