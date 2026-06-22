<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Fine extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id', 'user_id', 'library_id',
        'days_overdue', 'per_day_amount', 'total_amount',
        'waived_amount', 'payable_amount', 'status',
        'waived_by', 'waived_reason',
    ];

    protected $casts = [
        'days_overdue'   => 'integer',
        'per_day_amount' => 'decimal:2',
        'total_amount'   => 'decimal:2',
        'waived_amount'  => 'decimal:2',
        'payable_amount' => 'decimal:2',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function waivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'payable_id')
            ->where('payable_type', 'fine');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'partial']);
    }

    public function applyWaiver(float $amount, int $waivedBy, string $reason = ''): void
    {
        $this->waived_amount  = min($amount, $this->total_amount);
        $this->payable_amount = max(0, $this->total_amount - $this->waived_amount);
        $this->waived_by      = $waivedBy;
        $this->waived_reason  = $reason;
        $this->status         = $this->payable_amount == 0 ? 'waived' : 'partial';
        $this->save();
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', ['pending', 'partial']);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForLibrary($query, int $libraryId)
    {
        return $query->where('library_id', $libraryId);
    }
}
