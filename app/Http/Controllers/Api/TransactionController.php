<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\TransactionService;
use App\Services\BookService;
use App\Services\UserService;
use App\Models\Transaction;
use App\Exceptions\BorrowException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private TransactionService $transactionService,
        private BookService        $bookService,
        private UserService        $userService,
    ) {}

    public function issue(Request $request): JsonResponse
    {
        $request->validate([
            'user_barcode' => 'required|string',
            'book_barcode' => 'required|string',
        ]);

        $libraryId = $request->user()->library_id;

        $member = $this->userService->findByBarcode($request->user_barcode, $libraryId);
        if (! $member) {
            return ApiResponse::notFound('Member not found for barcode: ' . $request->user_barcode);
        }

        $copy = $this->bookService->findByBarcode($request->book_barcode, $libraryId);
        if (! $copy) {
            return ApiResponse::notFound('Book copy not found for barcode: ' . $request->book_barcode);
        }

        try {
            $transaction = $this->transactionService->issueBook(
                copy: $copy,
                user: $member,
                issuedBy: $request->user()
            );
        } catch (BorrowException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return ApiResponse::created([
            'transaction' => $transaction,
            'due_at'      => $transaction->due_at->toDateString(),
            'member'      => ['name' => $member->name, 'barcode' => $member->barcode],
            'book'        => ['title' => $copy->book->title, 'barcode' => $copy->barcode],
        ], 'Book issued successfully');
    }

    public function return(Request $request): JsonResponse
    {
        $request->validate([
            'book_barcode' => 'required|string',
        ]);

        $libraryId = $request->user()->library_id;

        $copy = $this->bookService->findByBarcode($request->book_barcode, $libraryId);
        if (! $copy) {
            return ApiResponse::notFound('Book copy not found for barcode: ' . $request->book_barcode);
        }

        $transaction = Transaction::where('book_copy_id', $copy->id)
            ->whereIn('status', ['issued', 'overdue'])
            ->latest()
            ->first();

        if (! $transaction) {
            return ApiResponse::error('No active issue found for this barcode.', 422);
        }

        try {
            $result = $this->transactionService->returnBook($transaction, $request->user());
        } catch (BorrowException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        $response = ['transaction' => $result['transaction']];

        if ($result['fine']) {
            $response['fine'] = [
                'id'             => $result['fine']->id,
                'days_overdue'   => $result['fine']->days_overdue,
                'per_day_amount' => $result['fine']->per_day_amount,
                'total_amount'   => $result['fine']->total_amount,
                'payable_amount' => $result['fine']->payable_amount,
                'status'         => $result['fine']->status,
            ];
            $message = "Book returned with a fine of ₹{$result['fine']->payable_amount}.";
        } else {
            $message = 'Book returned successfully. No fine applicable.';
        }

        return ApiResponse::success($response, $message);
    }

    public function renew(Request $request): JsonResponse
    {
        $request->validate([
            'book_barcode' => 'required|string',
        ]);

        $libraryId = $request->user()->library_id;

        $copy = $this->bookService->findByBarcode($request->book_barcode, $libraryId);
        if (! $copy) {
            return ApiResponse::notFound('Book copy not found for barcode: ' . $request->book_barcode);
        }

        $transaction = Transaction::where('book_copy_id', $copy->id)
            ->whereIn('status', ['issued', 'overdue'])
            ->latest()
            ->first();

        if (! $transaction) {
            return ApiResponse::error('No active issue found for this barcode.', 422);
        }

        try {
            $result = $this->transactionService->renewBook($transaction, $request->user());
        } catch (BorrowException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        $response = ['transaction' => $result['transaction']];

        if ($result['fine']) {
            $response['fine'] = [
                'id'             => $result['fine']->id,
                'days_overdue'   => $result['fine']->days_overdue,
                'payable_amount' => $result['fine']->payable_amount,
            ];
            $message = "Book renewed with a fine of ₹{$result['fine']->payable_amount}.";
        } else {
            $message = 'Book renewed successfully.';
        }

        return ApiResponse::success($response, $message);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => 'nullable|in:issued,returned,overdue,lost',
            'user_id'  => 'nullable|integer',
            'per_page' => 'nullable|integer|min:5|max:100',
        ]);

        $libraryId = $request->user()->library_id;

        $transactions = Transaction::forLibrary($libraryId)
            ->with('bookCopy.book', 'user', 'fine')
            ->when($request->status,  fn($q) => $q->where('status', $request->status))
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->latest('issued_at')
            ->paginate($request->per_page ?? 20);

        return ApiResponse::success($transactions);
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $transaction = Transaction::forLibrary($request->user()->library_id)
            ->with('bookCopy.book', 'user', 'issuedBy', 'returnedTo', 'fine', 'userSubscription.subscription')
            ->findOrFail($id);

        return ApiResponse::success($transaction);
    }

    public function overdue(Request $request): JsonResponse
    {
        $libraryId = $request->user()->library_id;

        $transactions = Transaction::forLibrary($libraryId)
            ->overdue()
            ->with('bookCopy.book', 'user', 'fine')
            ->latest('due_at')
            ->paginate($request->per_page ?? 20);

        return ApiResponse::success($transactions);
    }
}
