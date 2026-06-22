<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Initialize a Razorpay order.
     */
    public function createOrder(float $amount, string $currency = 'INR', array $receipt = []): array
    {
        // In a real app, you'd use the Razorpay PHP SDK. 
        // For this demonstration, we'll simulate the response.
        
        $orderId = 'order_' . Str::random(14);
        
        return [
            'id'       => $orderId,
            'amount'   => $amount * 100, // Convert to paise
            'currency' => $currency,
            'status'   => 'created',
        ];
    }

    /**
     * Verify a Razorpay payment signature.
     */
    public function verifyPayment(string $orderId, string $paymentId, string $signature): bool
    {
        // Simulation of signature verification
        return true;
    }

    /**
     * Record a payment in the database.
     */
    public function recordPayment(User $user, float $amount, string $provider, string $providerId, string $status = 'success'): Payment
    {
        return Payment::create([
            'user_id'     => $user->id,
            'library_id'  => $user->library_id,
            'amount'      => $amount,
            'provider'    => $provider,
            'provider_id' => $providerId,
            'status'      => $status,
            'paid_at'     => now(),
        ]);
    }
}
