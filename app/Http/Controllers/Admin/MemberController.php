<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\UserService;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function __construct(
        private UserService         $userService,
        private SubscriptionService $subscriptionService,
    ) {}

    public function index(Request $request)
    {
        $members = User::forLibrary(auth()->user()->library_id)
            ->members()
            ->when($request->search, fn($q) => $q->where(function ($q) use ($request) {
                $q->where('name',    'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%")
                    ->orWhere('barcode', $request->search);
            }))
            ->with('activeSubscription.subscription')
            ->paginate(20);

        return view('admin.members.index', compact('members'));
    }

    public function create()
    {
        $plans = Subscription::forLibrary(auth()->user()->library_id)->active()->get();
        return view('admin.members.create', compact('plans'));
    }

    public function store(Request $request)
    {
        $libraryId = auth()->user()->library_id;

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => "required|email|unique:users,email,NULL,id,library_id,{$libraryId}",
            'phone'    => 'nullable|string|max:20',
        ]);

        $this->userService->register($request->all(), $libraryId);
        return redirect()->route('admin.members.index')->with('success', 'Member registered.');
    }

    public function show(User $member)
    {
        $member->load([
            'activeSubscription.subscription',
            'transactions' => fn($q) => $q->with('bookCopy.book')->latest('issued_at'),
            'fines'        => fn($q) => $q->pending(),
        ]);
        $plans = Subscription::forLibrary(auth()->user()->library_id)->active()->get();
        return view('admin.members.show', compact('member', 'plans'));
    }

    public function edit(User $member)
    {
        return view('admin.members.edit', compact('member'));
    }

    public function update(Request $request, User $member)
    {
        $request->validate([
            'name'      => 'sometimes|string|max:255',
            'phone'     => 'nullable|string|max:20',
            'is_active' => 'nullable|boolean',
        ]);
        $member->update($request->only(['name', 'phone', 'address', 'is_active']));
        return redirect()->route('admin.members.show', $member)->with('success', 'Member updated.');
    }

    public function destroy(User $member)
    {
        // Soft deactivate — never hard delete members with transaction history
        $member->update(['is_active' => false]);
        return redirect()->route('admin.members.index')->with('success', 'Member deactivated.');
    }

    public function assignSubscription(Request $request, User $member)
    {
        $request->validate([
            'subscription_id' => 'required|exists:subscriptions,id',
            'gateway'         => 'nullable|in:razorpay,stripe,cash,manual',
        ]);

        $plan = Subscription::where('id', $request->subscription_id)
            ->where('library_id', auth()->user()->library_id)
            ->firstOrFail();

        $this->subscriptionService->assign($member, $plan, [
            'gateway' => $request->gateway ?? 'manual',
            'status'  => 'paid',
        ]);

        return back()->with('success', "Subscription '{$plan->name}' assigned successfully.");
    }

    public function lookupBarcode(Request $request)
    {
        $user = User::with('activeSubscription.subscription', 'fines')
            ->where('barcode',    $request->barcode)
            ->where('library_id', auth()->user()->library_id)
            ->first();

        if (! $user) return ApiResponse::notFound('Member not found.');

        return ApiResponse::success(array_merge($user->toArray(), [
            'has_pending_fine' => $user->hasActiveFine(),
        ]));
    }
}
