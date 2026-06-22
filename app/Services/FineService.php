<?php

namespace App\Services;

use App\Models\Fine;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class FineService
{
    public function createForTransaction(Transaction $transaction): Fine
    {
        $transaction->load('userSubscription.subscription');

        $daysOverdue  = (int) $transaction->due_at->diffInDays(now());
        $perDayAmount = (float) $transaction->userSubscription->subscription->fine_per_day;
        $totalAmount  = round($daysOverdue * $perDayAmount, 2);

        return Fine::create([
            'transaction_id' => $transaction->id,
            'user_id'        => $transaction->user_id,
            'library_id'     => $transaction->library_id,
            'days_overdue'   => $daysOverdue,
            'per_day_amount' => $perDayAmount,
            'total_amount'   => $totalAmount,
            'waived_amount'  => 0.00,
            'payable_amount' => $totalAmount,
            'status'         => 'pending',
        ]);
    }

    public function recalculate(Fine $fine): Fine
    {
        $fine->load('transaction.userSubscription.subscription');
        $transaction  = $fine->transaction;
        $end          = $transaction->returned_at ?? now();
        $daysOverdue  = (int) $transaction->due_at->diffInDays($end);
        $totalAmount  = round($daysOverdue * (float) $fine->per_day_amount, 2);
        $payable      = max(0, $totalAmount - (float) $fine->waived_amount);

        $fine->update([
            'days_overdue'   => $daysOverdue,
            'total_amount'   => $totalAmount,
            'payable_amount' => $payable,
        ]);

        return $fine->fresh();
    }

    public function payFine(Fine $fine, array $paymentData): array
    {
        return DB::transaction(function () use ($fine, $paymentData) {
            $payment = Payment::create([
                'library_id'         => $fine->library_id,
                'user_id'            => $fine->user_id,
                'payable_type'       => 'fine',
                'payable_id'         => $fine->id,
                'gateway'            => $paymentData['gateway'] ?? 'cash',
                'gateway_order_id'   => $paymentData['gateway_order_id'] ?? null,
                'gateway_payment_id' => $paymentData['gateway_payment_id'] ?? null,
                'amount'             => $fine->payable_amount,
                'currency'           => $paymentData['currency'] ?? 'INR',
                'status'             => 'paid',
                'paid_at'            => now(),
            ]);

            $fine->update(['status' => 'paid']);

            return compact('fine', 'payment');
        });
    }

    public function waiveFine(Fine $fine, float $amount, int $waivedBy, string $reason = ''): Fine
    {
        $fine->applyWaiver($amount, $waivedBy, $reason);
        return $fine->fresh();
    }

    public function syncOverdueStatus(int $libraryId): int
    {
        return Transaction::where('library_id', $libraryId)
            ->where('status', 'issued')
            ->where('due_at', '<', now())
            ->update(['status' => 'overdue']);
    }
}
