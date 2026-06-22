@extends('layouts.admin')
@section('title', 'Edit Plan')
@section('page-title', 'Edit Plan')

@section('header-actions')
    <a href="{{ route('admin.subscriptions.index') }}"
       class="text-sm text-gray-500 hover:text-gray-700">← Back to Plans</a>
@endsection

@section('content')
    <div class="max-w-xl pt-2">
        <form method="POST" action="{{ route('admin.subscriptions.update', $subscription) }}">
            @csrf
            @method('PUT')

            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-5">

                {{-- Header with active toggle --}}
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800">Plan Details</h3>
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <span class="text-sm text-gray-600">Active</span>
                        <div class="relative">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="sr-only peer"
                                {{ old('is_active', $subscription->is_active) ? 'checked' : '' }}>
                            <div class="w-10 h-6 bg-gray-200 rounded-full peer
                                    peer-checked:bg-indigo-600
                                    peer-checked:after:translate-x-4
                                    after:content-[''] after:absolute after:top-0.5 after:left-0.5
                                    after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all"></div>
                        </div>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Plan Name *</label>
                        <input type="text" name="name" value="{{ old('name', $subscription->name) }}" required
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('name') border-red-400 @enderror">
                        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Slug *</label>
                        <input type="text" name="slug" value="{{ old('slug', $subscription->slug) }}" required
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('slug') border-red-400 @enderror">
                        @error('slug') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Price (₹) *</label>
                        <input type="number" name="price" step="0.01" min="0" required
                               value="{{ old('price', $subscription->price) }}"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('price') border-red-400 @enderror">
                        @error('price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Duration (days) *</label>
                        <input type="number" name="duration_days" min="1" max="365" required
                               value="{{ old('duration_days', $subscription->duration_days) }}"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('duration_days') border-red-400 @enderror">
                        @error('duration_days') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Max Books *</label>
                        <input type="number" name="max_books" min="1" max="50" required
                               value="{{ old('max_books', $subscription->max_books) }}"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('max_books') border-red-400 @enderror">
                        @error('max_books') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fine per Day (₹) *</label>
                        <input type="number" name="fine_per_day" step="0.01" min="0" required
                               value="{{ old('fine_per_day', $subscription->fine_per_day) }}"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('fine_per_day') border-red-400 @enderror">
                        @error('fine_per_day') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Usage stats --}}
                @php
                    $activeCount = $subscription->userSubscriptions()->where('status','active')->where('expires_at','>',now())->count();
                    $totalCount  = $subscription->userSubscriptions()->count();
                @endphp
                <div class="pt-4 border-t border-gray-100 grid grid-cols-2 gap-3">
                    <div class="bg-gray-50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500">Active subscribers</p>
                        <p class="text-lg font-bold {{ $activeCount > 0 ? 'text-indigo-600' : 'text-gray-700' }}">{{ $activeCount }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500">Total enrolments</p>
                        <p class="text-lg font-bold text-gray-700">{{ $totalCount }}</p>
                    </div>
                </div>

                @if($activeCount > 0)
                    <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 text-xs text-amber-700">
                        <span class="font-semibold">Note:</span> Changing price or duration will only affect new subscriptions.
                        Existing active subscribers keep their current terms until expiry.
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-3 mt-4">
                <button type="submit"
                        class="bg-indigo-600 text-white px-6 py-2.5 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
                    Save Changes
                </button>
                <a href="{{ route('admin.subscriptions.index') }}"
                   class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
            </div>
        </form>

        {{-- Danger zone --}}
        <div class="mt-6 bg-white rounded-xl border border-red-200 p-5">
            <h3 class="font-semibold text-red-700 mb-1">Delete Plan</h3>
            <p class="text-xs text-gray-500 mb-4">
                Permanently removes this plan. Only allowed when there are no active subscribers.
                @if($activeCount > 0)
                    <span class="text-red-600 font-medium">This plan has {{ $activeCount }} active subscriber(s) and cannot be deleted.</span>
                @endif
            </p>
            <form method="POST" action="{{ route('admin.subscriptions.destroy', $subscription) }}"
                  onsubmit="return confirm('Delete plan \'{{ $subscription->name }}\'? This cannot be undone.')">
                @csrf
                @method('DELETE')
                <button type="submit"
                        {{ $activeCount > 0 ? 'disabled' : '' }}
                        class="border border-red-300 text-red-600 px-4 py-2 rounded-lg text-sm font-medium
                           hover:bg-red-50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                    Delete Plan
                </button>
            </form>
        </div>
    </div>
@endsection
