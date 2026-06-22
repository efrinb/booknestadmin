<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'library_id', 'name', 'slug', 'max_books',
        'duration_days', 'price', 'fine_per_day',
        'features', 'is_active',
    ];

    protected $casts = [
        'features'    => 'array',
        'is_active'   => 'boolean',
        'price'       => 'decimal:2',
        'fine_per_day'=> 'decimal:2',
    ];

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function userSubscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForLibrary($query, int $libraryId)
    {
        return $query->where('library_id', $libraryId);
    }
}
