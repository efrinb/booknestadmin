<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_copy_id', 'user_id', 'library_id',
        'user_subscription_id', 'issued_by', 'returned_to',
        'issued_at', 'due_at', 'returned_at', 'status', 'notes',
    ];

    protected $casts = [
        'issued_at'   => 'datetime',
        'due_at'      => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function userSubscription(): BelongsTo
    {
        return $this->belongsTo(UserSubscription::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function returnedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_to');
    }

    public function fine(): HasOne
    {
        return $this->hasOne(Fine::class);
    }

    public function isOverdue(): bool
    {
        return is_null($this->returned_at) && $this->due_at->isPast();
    }

    public function daysOverdue(): int
    {
        if ($this->due_at->isPast() === false) {
            return 0;
        }
        $end = $this->returned_at ?? now();
        return (int) max(0, $this->due_at->diffInDays($end));
    }

    public function calculatedFine(): float
    {
        $days = $this->daysOverdue();
        if ($days === 0) return 0.0;
        // Load subscription if not already loaded
        if (! $this->relationLoaded('userSubscription')) {
            $this->load('userSubscription.subscription');
        }
        return round($days * (float) $this->userSubscription->subscription->fine_per_day, 2);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['issued', 'overdue']);
    }

    public function scopeOverdue($query)
    {
        return $query->whereIn('status', ['issued', 'overdue'])
            ->where('due_at', '<', now());
    }

    public function scopeForLibrary($query, int $libraryId)
    {
        return $query->where('library_id', $libraryId);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
