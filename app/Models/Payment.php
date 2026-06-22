<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'library_id', 'user_id', 'payable_type', 'payable_id',
        'gateway', 'gateway_order_id', 'gateway_payment_id',
        'amount', 'currency', 'status', 'paid_at', 'metadata',
    ];

    protected $casts = [
        'amount'   => 'decimal:2',
        'paid_at'  => 'datetime',
        'metadata' => 'array',
    ];

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payable(): BelongsTo
    {
        return match($this->payable_type) {
            'subscription' => $this->belongsTo(UserSubscription::class, 'payable_id'),
            'fine'         => $this->belongsTo(Fine::class, 'payable_id'),
            default        => $this->belongsTo(UserSubscription::class, 'payable_id'),
        };
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function markPaid(string $gatewayPaymentId, array $metadata = []): void
    {
        $this->update([
            'status'              => 'paid',
            'gateway_payment_id'  => $gatewayPaymentId,
            'paid_at'             => now(),
            'metadata'            => array_merge($this->metadata ?? [], $metadata),
        ]);
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeForGateway($query, string $gateway, string $orderId)
    {
        return $query->where('gateway', $gateway)
            ->where('gateway_order_id', $orderId);
    }

    public function scopeForLibrary($query, int $libraryId)
    {
        return $query->where('library_id', $libraryId);
    }
}
