<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\FineService;
use App\Services\PaymentService;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FineController extends Controller
{
    public function __construct(
        private FineService    $fineService,
        private PaymentService $paymentService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => 'nullable|in:pending,paid,waived,partial',
            'user_id'  => 'nullable|integer',
            'per_page' => 'nullable|integer|min:5|max:100',
        ]);

        $fines = Fine::forLibrary($request->user()->library_id)
            ->with('user', 'transaction.bookCopy.book')
            ->when($request->status,  fn($q) => $q->where('status', $request->status))
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->latest()
            ->paginate($request->per_page ?? 20);

        return ApiResponse::success($fines);
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $fine = Fine::forLibrary($request->user()->library_id)
            ->with('user', 'transaction.bookCopy.book', 'waivedBy', 'payment')
            ->findOrFail($id);

        return ApiResponse::success($fine);
    }

    public function pay(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'gateway'            => 'nullable|in:razorpay,stripe,cash,manual',
            'gateway_order_id'   => 'nullable|string',
            'gateway_payment_id' => 'nullable|string',
        ]);

        $fine = Fine::forLibrary($request->user()->library_id)
            ->where('status', '!=', 'paid')
            ->findOrFail($id);

        $result = $this->fineService->payFine($fine, $request->all());

        return ApiResponse::success($result, "Fine of ₹{$fine->payable_amount} marked as paid.");
    }

    public function waive(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:255',
        ]);

        $fine = Fine::forLibrary($request->user()->library_id)
            ->where('status', '!=', 'paid')
            ->findOrFail($id);

        if ($request->amount > $fine->total_amount) {
            return ApiResponse::error('Waiver amount cannot exceed fine total.', 422);
        }

        $fine = $this->fineService->waiveFine(
            $fine,
            (float) $request->amount,
            $request->user()->id,
            $request->reason ?? ''
        );

        return ApiResponse::success($fine, 'Fine waiver applied successfully.');
    }

    public function userFines(Request $request, int $userId): JsonResponse
    {
        $user = User::forLibrary($request->user()->library_id)->findOrFail($userId);

        $fines = $user->fines()
            ->with('transaction.bookCopy.book', 'payment')
            ->latest()
            ->get();

        $summary = [
            'total_pending' => $fines->whereIn('status', ['pending', 'partial'])->sum('payable_amount'),
            'total_paid'    => $fines->where('status', 'paid')->sum('total_amount'),
            'total_waived'  => $fines->sum('waived_amount'),
        ];

        return ApiResponse::success(compact('fines', 'summary'));
    }
}
