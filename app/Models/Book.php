<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = ['isbn', 'title', 'description', 'publisher', 'published_year', 'category_id'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    /** Боломжит хувийн тоог N+1 асуулгагүйгээр нэг дор тоолно. */
    public function scopeWithAvailability(Builder $q): Builder
    {
        return $q->withCount([
            'copies',
            'copies as available_count' => fn ($c) => $c->where('status', BookCopy::AVAILABLE),
        ]);
    }

    /**
     * Хайлт: нэр, агуулга, зохиогч, ISBN-ээр.
     * Бүх утга parameter binding-ээр дамждаг тул SQL injection боломжгүй.
     */
    public function scopeSearch(Builder $q, ?string $term, string $field = 'all'): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $like = '%' . $term . '%';

        return match ($field) {
            'title' => $q->where('title', 'like', $like),
            'description' => $q->where('description', 'like', $like),
            'author' => $q->whereHas('authors', fn ($a) => $a->where('name', 'like', $like)),
            'isbn' => $q->where('isbn', 'like', preg_replace('/[^0-9Xx]/', '', $term) . '%'),
            default => $q->where(fn ($w) => $w
                ->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('isbn', 'like', $like)
                ->orWhereHas('authors', fn ($a) => $a->where('name', 'like', $like))),
        };
    }

    public function authorNames(): string
    {
        return $this->authors->pluck('name')->join(', ');
    }
}
