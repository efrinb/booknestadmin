<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index()
    {
        $plans = Subscription::forLibrary(auth()->user()->library_id)
            ->withCount('userSubscriptions')
            ->get();

        return view('admin.subscriptions.index', compact('plans'));
    }

    public function store(Request $request)
    {
        $libraryId = auth()->user()->library_id;

        $request->validate([
            'name'         => 'required|string|max:100',
            'slug'         => "required|string|max:100|alpha_dash|unique:subscriptions,slug,NULL,id,library_id,{$libraryId}",
            'max_books'    => 'required|integer|min:1|max:50',
            'duration_days'=> 'required|integer|min:1|max:365',
            'price'        => 'required|numeric|min:0',
            'fine_per_day' => 'required|numeric|min:0',
        ]);

        Subscription::create(array_merge(
            $request->only(['name', 'slug', 'max_books', 'duration_days', 'price', 'fine_per_day']),
            ['library_id' => $libraryId]
        ));

        return redirect()->route('admin.subscriptions.index')->with('success', 'Plan created.');
    }

    public function edit(Subscription $subscription)
    {
        abort_if($subscription->library_id !== auth()->user()->library_id, 403);
        return view('admin.subscriptions.edit', compact('subscription'));
    }

    public function update(Request $request, Subscription $subscription)
    {
        abort_if($subscription->library_id !== auth()->user()->library_id, 403);

        $libraryId = auth()->user()->library_id;

        $request->validate([
            'name'         => 'required|string|max:100',
            'slug'         => "required|string|max:100|alpha_dash|unique:subscriptions,slug,{$subscription->id},id,library_id,{$libraryId}",
            'max_books'    => 'required|integer|min:1|max:50',
            'duration_days'=> 'required|integer|min:1|max:365',
            'price'        => 'required|numeric|min:0',
            'fine_per_day' => 'required|numeric|min:0',
            'is_active'    => 'nullable|boolean',
        ]);

        $subscription->update(
            $request->only(['name', 'slug', 'max_books', 'duration_days', 'price', 'fine_per_day', 'is_active'])
        );

        return redirect()->route('admin.subscriptions.index')->with('success', "Plan \"{$subscription->name}\" updated.");
    }

    public function destroy(Subscription $subscription)
    {
        abort_if($subscription->library_id !== auth()->user()->library_id, 403);

        // Prevent deletion if active subscribers exist
        $activeCount = $subscription->userSubscriptions()
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->count();

        if ($activeCount > 0) {
            return redirect()->route('admin.subscriptions.index')
                ->with('error', "Cannot delete \"{$subscription->name}\" — {$activeCount} active subscriber(s). Deactivate the plan instead.");
        }

        $subscription->delete();

        return redirect()->route('admin.subscriptions.index')->with('success', 'Plan deleted.');
    }
}
