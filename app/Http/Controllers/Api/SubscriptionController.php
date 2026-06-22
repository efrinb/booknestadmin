<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\SubscriptionService;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService,
        private PaymentService      $paymentService
    ) {}

    public function plans(Request $request): JsonResponse
    {
        $plans = Subscription::forLibrary($request->user()->library_id)
            ->active()
            ->get();

        return ApiResponse::success($plans);
    }

    public function storePlan(Request $request): JsonResponse
    {
        $request->validate([
            'name'         => 'required|string|max:100',
            'slug'         => 'required|string|max:100|alpha_dash',
            'max_books'    => 'required|integer|min:1|max:50',
            'duration_days'=> 'required|integer|min:1|max:365',
            'price'        => 'required|numeric|min:0',
            'fine_per_day' => 'required|numeric|min:0',
            'features'     => 'nullable|array',
        ]);

        $libraryId = $request->user()->library_id;

        $exists = Subscription::where('library_id', $libraryId)
            ->where('slug', $request->slug)
            ->exists();

        if ($exists) {
            return ApiResponse::error('A plan with this slug already exists.', 422);
        }

        $plan = Subscription::create(
            array_merge($request->all(), ['library_id' => $libraryId])
        );

        return ApiResponse::created($plan, 'Subscription plan created');
    }

    public function assign(Request $request, int $userId): JsonResponse
    {
        $request->validate([
            'subscription_id'    => 'required|integer|exists:subscriptions,id',
            'gateway'            => 'nullable|in:razorpay,stripe,cash,manual',
            'gateway_order_id'   => 'nullable|string',
            'gateway_payment_id' => 'nullable|string',
            'payment_status'     => 'nullable|in:pending,paid',
        ]);

        $libraryId = $request->user()->library_id;

        $user = User::forLibrary($libraryId)->findOrFail($userId);

        $plan = Subscription::where('id', $request->subscription_id)
            ->where('library_id', $libraryId)
            ->where('is_active', true)
            ->firstOrFail();

        $userSubscription = $this->subscriptionService->assign($user, $plan, [
            'gateway'            => $request->gateway ?? 'manual',
            'gateway_order_id'   => $request->gateway_order_id,
            'gateway_payment_id' => $request->gateway_payment_id,
            'status'             => $request->payment_status ?? 'paid',
        ]);

        return ApiResponse::created($userSubscription, 'Subscription assigned successfully');
    }

    public function history(Request $request, int $userId): JsonResponse
    {
        $user = User::forLibrary($request->user()->library_id)->findOrFail($userId);

        $history = $user->userSubscriptions()
            ->with('subscription', 'payment')
            ->latest()
            ->paginate(10);

        return ApiResponse::success($history);
    }
}
