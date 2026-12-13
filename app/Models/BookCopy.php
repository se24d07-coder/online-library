<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookCopy extends Model
{
    public const AVAILABLE = 'available';
    public const RESERVED = 'reserved';
    public const RENTED = 'rented';
    public const LOST = 'lost';

    protected $fillable = ['book_id', 'barcode', 'status'];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
