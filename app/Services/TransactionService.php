<?php

namespace App\Services;

use App\Models\User;
use App\Models\BookCopy;
use App\Models\Transaction;
use App\Models\UserSubscription;
use App\Exceptions\BorrowException;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function __construct(
        private FineService         $fineService,
        private NotificationService $notificationService
    ) {}

    public function issueBook(BookCopy $copy, User $user, User $issuedBy): Transaction
    {
        return DB::transaction(function () use ($copy, $user, $issuedBy) {
            $this->assertCanBorrow($copy, $user);

            /** @var UserSubscription $sub */
            $sub = UserSubscription::with('subscription')
                ->where('user_id', $user->id)
                ->where('library_id', $user->library_id)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->firstOrFail();

            $transaction = Transaction::create([
                'book_copy_id'         => $copy->id,
                'user_id'              => $user->id,
                'library_id'           => $user->library_id,
                'user_subscription_id' => $sub->id,
                'issued_by'            => $issuedBy->id,
                'issued_at'            => now(),
                'due_at'               => now()->addDays($sub->subscription->duration_days),
                'status'               => 'issued',
            ]);

            // Update copy status
            $copy->update(['status' => 'issued']);

            // Decrement book availability
            $copy->book()->decrement('available_copies');

            // Increment borrow count on subscription
            $sub->increment('books_borrowed');

            // Notify user via WhatsApp
            $this->notificationService->notifyBookIssued($user, $copy->book->title, $transaction->due_at->toDateString());

            return $transaction->load('bookCopy.book', 'user', 'issuedBy');
        });
    }

    public function returnBook(Transaction $transaction, User $returnedTo): array
    {
        return DB::transaction(function () use ($transaction, $returnedTo) {
            if ($transaction->status === 'returned') {
                throw new BorrowException('This book has already been returned.');
            }

            $returnedAt = now();
            $isOverdue  = $returnedAt->gt($transaction->due_at);
            $fine       = null;

            $transaction->update([
                'returned_at' => $returnedAt,
                'returned_to' => $returnedTo->id,
                'status'      => 'returned',
            ]);

            // Restore copy availability
            $transaction->bookCopy->update(['status' => 'available']);
            $transaction->bookCopy->book()->increment('available_copies');

            // Decrement subscription borrow count
            $transaction->userSubscription->decrement('books_borrowed');

            // Create fine if overdue
            if ($isOverdue) {
                $fine = $this->fineService->createForTransaction($transaction);
            }

            // Notify user via WhatsApp
            $this->notificationService->notifyBookReturned($transaction->user, $transaction->bookCopy->book->title, $fine?->payable_amount);

            return [
                'transaction' => $transaction->fresh()->load('bookCopy.book', 'user', 'fine'),
                'fine'        => $fine,
            ];
        });
    }

    public function renewBook(Transaction $transaction, User $renewedBy): array
    {
        return DB::transaction(function () use ($transaction, $renewedBy) {
            if ($transaction->status === 'returned') {
                throw new BorrowException('Cannot renew a book that has already been returned.');
            }

            $now = now();
            $isOverdue = $now->gt($transaction->due_at);
            $fine = null;

            // Create fine if overdue before renewing
            if ($isOverdue) {
                $fine = $this->fineService->createForTransaction($transaction);
            }

            // Extend due date based on subscription duration
            $transaction->load('userSubscription.subscription');
            $newDueAt = $transaction->due_at->addDays($transaction->userSubscription->subscription->duration_days);

            $transaction->update([
                'due_at' => $newDueAt,
                'status' => 'issued', // Ensure status is 'issued' even if it was 'overdue'
                'notes'  => ($transaction->notes ? $transaction->notes . "\n" : "") . "Renewed on {$now->toDateString()} by {$renewedBy->name}.",
            ]);

            // Notify user via WhatsApp
            $this->notificationService->notifyBookIssued($transaction->user, $transaction->bookCopy->book->title, $transaction->due_at->toDateString(), true);

            return [
                'transaction' => $transaction->fresh()->load('bookCopy.book', 'user', 'fine'),
                'fine'        => $fine,
            ];
        });
    }

    private function assertCanBorrow(BookCopy $copy, User $user): void
    {
        if (! $copy->isAvailable()) {
            throw new BorrowException("This copy (barcode: {$copy->barcode}) is not available.");
        }

        if (! $user->is_active) {
            throw new BorrowException('User account is inactive.');
        }

        $sub = UserSubscription::with('subscription')
            ->where('user_id', $user->id)
            ->where('library_id', $user->library_id)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->first();

        if (! $sub) {
            throw new BorrowException('User does not have an active subscription.');
        }

        if (! $sub->canBorrow()) {
            throw new BorrowException(
                "Borrow limit reached. Plan allows {$sub->subscription->max_books} book(s). " .
                "Currently borrowed: {$sub->books_borrowed}."
            );
        }

        $hasPendingFine = $user->fines()->whereIn('status', ['pending', 'partial'])->exists();
        if ($hasPendingFine) {
            throw new BorrowException('User has unpaid fines. Please clear dues before borrowing.');
        }

        $alreadyBorrowed = Transaction::where('book_copy_id', $copy->id)
            ->whereIn('status', ['issued', 'overdue'])
            ->exists();

        if ($alreadyBorrowed) {
            throw new BorrowException('This copy is already issued and not yet returned.');
        }
    }
}
