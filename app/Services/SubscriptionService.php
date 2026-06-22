<?php

namespace App\Services;

use App\Models\User;
use App\Models\Subscription;
use App\Models\UserSubscription;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function assign(User $user, Subscription $subscription, array $paymentData = []): UserSubscription
    {
        return DB::transaction(function () use ($user, $subscription, $paymentData) {
            // Cancel any existing active subscription
            UserSubscription::where('user_id', $user->id)
                ->where('library_id', $user->library_id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            // Create payment record first
            $payment = Payment::create([
                'library_id'   => $user->library_id,
                'user_id'      => $user->id,
                'payable_type' => 'subscription',
                'payable_id'   => 0, // updated after userSub is created
                'gateway'      => $paymentData['gateway'] ?? 'manual',
                'amount'       => $subscription->price,
                'currency'     => $user->library->currency ?? 'INR',
                'status'       => $paymentData['status'] ?? 'paid',
                'paid_at' => ($paymentData['status'] ?? 'paid') === 'paid' ? now() : null,
                'gateway_order_id'   => $paymentData['gateway_order_id'] ?? null,
                'gateway_payment_id' => $paymentData['gateway_payment_id'] ?? null,
            ]);

            $startsAt = now();
            $expiresAt = now()->addDays($subscription->duration_days);

            $userSubscription = UserSubscription::create([
                'user_id'         => $user->id,
                'subscription_id' => $subscription->id,
                'library_id'      => $user->library_id,
                'payment_id'      => $payment->id,
                'starts_at'       => $startsAt,
                'expires_at'      => $expiresAt,
                'books_borrowed'  => 0,
                'status'          => 'active',
            ]);

            // Update payable_id now that we have the userSubscription id
            $payment->update(['payable_id' => $userSubscription->id]);

            return $userSubscription->load('subscription', 'payment');
        });
    }

    public function getActiveSubscription(User $user): ?UserSubscription
    {
        return UserSubscription::with('subscription')
            ->where('user_id', $user->id)
            ->where('library_id', $user->library_id)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();
    }

    public function expireOverdue(int $libraryId): int
    {
        return UserSubscription::where('library_id', $libraryId)
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }
}
