@extends('layouts.admin')
@section('title', $member->name)
@section('page-title', $member->name)

@section('header-actions')
    <a href="{{ route('admin.members.index') }}"
       class="text-sm text-gray-500 hover:text-gray-700">← Back</a>
    <a href="{{ route('admin.members.edit', $member) }}"
       class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700">
        Edit
    </a>
@endsection

@section('content')
    <div class="space-y-6 pt-2">

        {{-- Profile card --}}
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold text-xl flex-shrink-0">
                        {{ strtoupper(substr($member->name, 0, 1)) }}
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">{{ $member->name }}</h2>
                        <p class="text-sm text-gray-500">{{ $member->email }}</p>
                        @if($member->phone)
                            <p class="text-sm text-gray-500">{{ $member->phone }}</p>
                        @endif
                    </div>
                </div>
                <x-badge color="{{ $member->is_active ? 'green' : 'red' }}">
                    {{ $member->is_active ? 'Active' : 'Inactive' }}
                </x-badge>
            </div>

            <div class="mt-5 grid grid-cols-2 sm:grid-cols-4 gap-4 pt-5 border-t border-gray-100">
                <div>
                    <p class="text-xs text-gray-500">Member Barcode</p>
                    <p class="text-sm font-mono font-medium text-gray-800 mt-0.5">{{ $member->barcode ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">ID Proof</p>
                    <p class="text-sm text-gray-800 mt-0.5">
                        {{ $member->id_proof_type ?? '—' }}
                        @if($member->id_proof_number)
                            <span class="font-mono text-xs text-gray-500">· {{ $member->id_proof_number }}</span>
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Joined</p>
                    <p class="text-sm text-gray-800 mt-0.5">{{ $member->created_at->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Address</p>
                    <p class="text-sm text-gray-800 mt-0.5">{{ $member->address ?? '—' }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Left col: subscription + assign --}}
            <div class="space-y-4">

                {{-- Current subscription --}}
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <h3 class="font-semibold text-gray-800 mb-4">Subscription</h3>
                    @if($member->activeSubscription)
                        @php $sub = $member->activeSubscription; @endphp
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-800">{{ $sub->subscription->name }}</span>
                                <x-badge color="green">Active</x-badge>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-500">Books borrowed</p>
                                    <p class="text-sm font-semibold text-gray-800">
                                        {{ $sub->books_borrowed }} / {{ $sub->subscription->max_books }}
                                    </p>
                                </div>
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <p class="text-xs text-gray-500">Expires</p>
                                    <p class="text-sm font-semibold {{ $sub->expires_at->isPast() ? 'text-red-600' : 'text-gray-800' }}">
                                        {{ $sub->expires_at->format('d M Y') }}
                                    </p>
                                </div>
                            </div>
                            <p class="text-xs text-gray-400">Fine/day: ₹{{ $sub->subscription->fine_per_day }}</p>
                        </div>
                    @else
                        <p class="text-sm text-gray-400 mb-3">No active subscription.</p>
                    @endif
                </div>

                {{-- Assign plan --}}
                @if($plans->count())
                    <div class="bg-white rounded-xl border border-gray-200 p-5">
                        <h3 class="font-semibold text-gray-800 mb-4">Assign Plan</h3>
                        <form method="POST" action="{{ route('admin.members.subscription.assign', $member) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Select Plan *</label>
                                <select name="subscription_id" required
                                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">Choose a plan…</option>
                                    @foreach($plans as $plan)
                                        <option value="{{ $plan->id }}">
                                            {{ $plan->name }} — ₹{{ number_format($plan->price, 2) }} / {{ $plan->duration_days }}d
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Payment Method</label>
                                <select name="gateway"
                                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    @foreach(['cash' => 'Cash', 'manual' => 'Manual', 'razorpay' => 'Razorpay', 'stripe' => 'Stripe'] as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit"
                                    class="w-full bg-indigo-600 text-white py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
                                Assign Subscription
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Deactivate --}}
                @if($member->is_active)
                    <form method="POST" action="{{ route('admin.members.destroy', $member) }}"
                          onsubmit="return confirm('Deactivate {{ $member->name }}? They will not be able to borrow books.')">
                        @csrf @method('DELETE')
                        <button class="w-full border border-red-200 text-red-600 py-2 rounded-lg text-sm font-medium hover:bg-red-50 transition-colors">
                            Deactivate Member
                        </button>
                    </form>
                @endif
            </div>

            {{-- Right col: active borrows + fines --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Currently borrowed --}}
                <div class="bg-white rounded-xl border border-gray-200">
                    <div class="px-5 py-4 border-b border-gray-100">
                        <h3 class="font-semibold text-gray-800">Currently Borrowed</h3>
                    </div>
                    @forelse($member->transactions->whereIn('status', ['issued', 'overdue']) as $tx)
                        <div class="px-5 py-3 flex items-center justify-between border-b border-gray-50 last:border-0">
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $tx->bookCopy->book->title }}</p>
                                <p class="text-xs text-gray-500 font-mono">{{ $tx->bookCopy->barcode }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500">Due</p>
                                <p class="text-sm font-medium {{ $tx->due_at->isPast() ? 'text-red-600' : 'text-gray-700' }}">
                                    {{ $tx->due_at->format('d M Y') }}
                                </p>
                                @if($tx->due_at->isPast())
                                    <x-badge color="red">{{ $tx->due_at->diffInDays(now()) }}d overdue</x-badge>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-4 text-sm text-gray-400">No books currently borrowed.</p>
                    @endforelse
                </div>

                {{-- Transaction History --}}
                <div class="bg-white rounded-xl border border-gray-200">
                    <div class="px-5 py-4 border-b border-gray-100">
                        <h3 class="font-semibold text-gray-800">Transaction History</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                                    <th class="px-5 py-3 font-medium">Book</th>
                                    <th class="px-5 py-3 font-medium">Issued</th>
                                    <th class="px-5 py-3 font-medium">Returned</th>
                                    <th class="px-5 py-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($member->transactions as $tx)
                                    <tr>
                                        <td class="px-5 py-4">
                                            <p class="font-medium text-gray-800">{{ $tx->bookCopy->book->title }}</p>
                                            <p class="text-xs text-gray-500 font-mono">{{ $tx->bookCopy->barcode }}</p>
                                        </td>
                                        <td class="px-5 py-4 text-gray-600">
                                            {{ $tx->issued_at->format('d M Y') }}
                                        </td>
                                        <td class="px-5 py-4 text-gray-600">
                                            {{ $tx->returned_at ? $tx->returned_at->format('d M Y') : '—' }}
                                        </td>
                                        <td class="px-5 py-4">
                                            @php
                                                $color = 'gray';
                                                if($tx->status === 'returned') $color = 'green';
                                                elseif($tx->status === 'issued') $color = 'blue';
                                                elseif($tx->status === 'overdue') $color = 'red';
                                            @endphp
                                            <x-badge color="{{ $color }}">{{ ucfirst($tx->status) }}</x-badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-4 text-center text-gray-400">No transaction history found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Pending fines --}}
                <div class="bg-white rounded-xl border border-gray-200">
                    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-semibold text-gray-800">Pending Fines</h3>
                        <a href="{{ route('admin.fines.index', ['user_id' => $member->id]) }}"
                           class="text-xs text-indigo-600 hover:underline">View all</a>
                    </div>
                    @forelse($member->fines as $fine)
                        <div class="px-5 py-3 flex items-center justify-between border-b border-gray-50 last:border-0">
                            <div>
                                <p class="text-sm font-medium text-gray-800">
                                    {{ $fine->transaction->bookCopy->book->title ?? 'Unknown' }}
                                </p>
                                <p class="text-xs text-gray-500">{{ $fine->days_overdue }} days · ₹{{ $fine->per_day_amount }}/day</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-semibold text-red-600">₹{{ $fine->payable_amount }}</span>
                                <form method="POST" action="{{ route('admin.fines.pay', $fine) }}">
                                    @csrf
                                    <input type="hidden" name="gateway" value="cash">
                                    <button class="text-xs bg-green-100 text-green-700 px-2.5 py-1 rounded-lg hover:bg-green-200">
                                        Pay
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-4 text-sm text-gray-400">No pending fines.</p>
                    @endforelse
                </div>

            </div>
        </div>
    </div>
@endsection
