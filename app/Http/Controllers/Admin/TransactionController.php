<?php


namespace App\Http\Controllers\Admin;

use App\Exceptions\BorrowException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Transaction;
use App\Services\BookService;
use App\Services\TransactionService;
use App\Services\UserService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private TransactionService $transactionService,
        private BookService        $bookService,
        private UserService        $userService,
    )
    {
    }

    public function index(Request $request)
    {
        $transactions = Transaction::forLibrary(auth()->user()->library_id)
            ->with('bookCopy.book', 'user', 'fine')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest('issued_at')
            ->paginate(20);

        return view('admin.transactions.index', compact('transactions'));
    }

    public function scan()
    {
        return view('admin.transactions.scan');
    }

    public function issue(Request $request)
    {
        $request->validate([
            'user_barcode' => 'required|string',
            'book_barcode' => 'required|string',
        ]);

        $libraryId = auth()->user()->library_id;
        $member = $this->userService->findByBarcode($request->user_barcode, $libraryId);
        $copy = $this->bookService->findByBarcode($request->book_barcode, $libraryId);

        if (!$member) return ApiResponse::notFound('Member not found.');
        if (!$copy) return ApiResponse::notFound('Book copy not found.');

        try {
            $transaction = $this->transactionService->issueBook($copy, $member, auth()->user());
        } catch (BorrowException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return ApiResponse::success([
            'transaction' => $transaction,
            'due_at' => $transaction->due_at->toDateString(),
        ], 'Book issued successfully.');
    }

    public function return(Request $request)
    {
        $request->validate(['book_barcode' => 'required|string']);

        $copy = $this->bookService->findByBarcode($request->book_barcode, auth()->user()->library_id);
        if (!$copy) return ApiResponse::notFound('Book copy not found.');

        $transaction = Transaction::where('book_copy_id', $copy->id)
            ->whereIn('status', ['issued', 'overdue'])
            ->latest()->first();

        if (!$transaction) return ApiResponse::error('No active issue found.', 422);

        try {
            $result = $this->transactionService->returnBook($transaction, auth()->user());
        } catch (BorrowException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return ApiResponse::success($result, $result['fine']
            ? "Returned with fine ₹{$result['fine']->payable_amount}."
            : 'Book returned successfully.');
    }

    public function show(Transaction $transaction)
    {
        abort_if($transaction->library_id !== auth()->user()->library_id, 403);

        $transaction->load(
            'bookCopy.book',
            'user',
            'issuedBy',
            'returnedTo',
            'userSubscription.subscription',
            'fine.payment',
            'fine.waivedBy'
        );

        return view('admin.transactions.show', compact('transaction'));
    }

    public function renew(Request $request)
    {
        $request->validate(['book_barcode' => 'required|string']);

        $copy = $this->bookService->findByBarcode($request->book_barcode, auth()->user()->library_id);
        if (!$copy) return ApiResponse::notFound('Book copy not found.');

        $transaction = Transaction::where('book_copy_id', $copy->id)
            ->whereIn('status', ['issued', 'overdue'])
            ->latest()->first();

        if (!$transaction) return ApiResponse::error('No active issue found.', 422);

        try {
            $result = $this->transactionService->renewBook($transaction, auth()->user());
        } catch (BorrowException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return ApiResponse::success($result, $result['fine']
            ? "Renewed with fine ₹{$result['fine']->payable_amount}."
            : 'Book renewed successfully.');
    }
}
