@extends('layouts.admin')
@section('title', 'Subscriptions')
@section('page-title', 'Subscription Plans')

@section('header-actions')
    <button onclick="document.getElementById('create-plan-modal').classList.remove('hidden')"
            class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700">
        + New Plan
    </button>
@endsection

@section('content')
    <div class="space-y-6 pt-2">

        {{-- Plans grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($plans as $plan)
                <div class="bg-white rounded-xl border border-gray-200 p-5 flex flex-col gap-3">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $plan->name }}</h3>
                            <p class="text-xs text-gray-500 font-mono mt-0.5">{{ $plan->slug }}</p>
                        </div>
                        <x-badge color="{{ $plan->is_active ? 'green' : 'gray' }}">
                            {{ $plan->is_active ? 'Active' : 'Inactive' }}
                        </x-badge>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500">Price</p>
                            <p class="font-semibold text-gray-800">₹{{ number_format($plan->price, 2) }}</p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500">Duration</p>
                            <p class="font-semibold text-gray-800">{{ $plan->duration_days }} days</p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500">Max Books</p>
                            <p class="font-semibold text-gray-800">{{ $plan->max_books }}</p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500">Fine/Day</p>
                            <p class="font-semibold text-gray-800">₹{{ $plan->fine_per_day }}</p>
                        </div>
                    </div>
                    <p class="text-xs text-gray-400">{{ $plan->userSubscriptions()->count() }} enrolments</p>
                </div>
            @empty
                <div class="col-span-3 py-12 text-center text-sm text-gray-400">No plans yet.</div>
            @endforelse
        </div>

        {{-- Create plan modal (inline, no JS lib needed) --}}
        <div id="create-plan-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40"
                 onclick="document.getElementById('create-plan-modal').classList.add('hidden')"></div>
            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md p-6 z-10">
                <h3 class="font-semibold text-gray-800 mb-4">New Subscription Plan</h3>
                <form method="POST" action="{{ route('admin.subscriptions.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label class="text-xs font-medium text-gray-700">Plan Name *</label>
                            <input type="text" name="name" required
                                   class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div class="col-span-2">
                            <label class="text-xs font-medium text-gray-700">Slug *</label>
                            <input type="text" name="slug" required placeholder="e.g. basic-monthly"
                                   class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-700">Price (₹) *</label>
                            <input type="number" name="price" step="0.01" min="0" required
                                   class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-700">Duration (days) *</label>
                            <input type="number" name="duration_days" min="1" max="365" required
                                   class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-700">Max Books *</label>
                            <input type="number" name="max_books" min="1" max="50" required
                                   class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-700">Fine/Day (₹) *</label>
                            <input type="number" name="fine_per_day" step="0.01" min="0" required
                                   class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div class="flex gap-3 pt-2">
                        <button type="submit"
                                class="flex-1 bg-indigo-600 text-white py-2.5 rounded-lg text-sm font-medium hover:bg-indigo-700">
                            Create Plan
                        </button>
                        <button type="button"
                                onclick="document.getElementById('create-plan-modal').classList.add('hidden')"
                                class="px-4 py-2.5 border border-gray-300 text-gray-600 rounded-lg text-sm hover:bg-gray-50">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
