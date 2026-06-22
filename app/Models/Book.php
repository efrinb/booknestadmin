<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'library_id', 'isbn', 'title', 'author', 'publisher',
        'published_year', 'genre', 'language', 'description',
        'cover_url', 'total_copies', 'available_copies', 'is_active',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'published_year' => 'integer',
        'total_copies'   => 'integer',
        'available_copies'=> 'integer',
    ];

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function availableCopies(): HasMany
    {
        return $this->hasMany(BookCopy::class)->where('status', 'available');
    }

    public function isAvailable(): bool
    {
        return $this->available_copies > 0;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForLibrary($query, int $libraryId)
    {
        return $query->where('library_id', $libraryId);
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('author', 'like', "%{$term}%")
                ->orWhere('isbn', 'like', "%{$term}%");
        });
    }
}
