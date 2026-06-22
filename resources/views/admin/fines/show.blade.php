@extends('layouts.admin')
@section('title', 'Fine Detail')
@section('page-title', 'Fine Detail')

@section('header-actions')
    <a href="{{ route('admin.fines.index') }}"
       class="text-sm text-gray-500 hover:text-gray-700">← Back to Fines</a>
@endsection

@section('content')
    <div class="max-w-2xl pt-2 space-y-5">

        {{-- Fine summary card --}}
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <div class="flex items-start justify-between mb-5">
                <div>
                    <h3 class="font-semibold text-gray-900">Fine #{{ $fine->id }}</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Created {{ $fine->created_at->format('d M Y, h:i A') }}</p>
                </div>
                @php $sc = ['pending' => 'amber', 'partial' => 'blue', 'paid' => 'green', 'waived' => 'gray']; @endphp
                <x-badge color="{{ $sc[$fine->status] ?? 'gray' }}">{{ ucfirst($fine->status) }}</x-badge>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-xs text-gray-500">Member</p>
                    <p class="text-sm font-medium text-gray-800 mt-0.5">{{ $fine->user->name }}</p>
                    <p class="text-xs text-gray-400">{{ $fine->user->email }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Book</p>
                    <p class="text-sm font-medium text-gray-800 mt-0.5">{{ $fine->transaction->bookCopy->book->title }}</p>
                    <p class="text-xs font-mono text-gray-400">{{ $fine->transaction->bookCopy->barcode }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Due date</p>
                    <p class="text-sm font-medium text-gray-800 mt-0.5">{{ $fine->transaction->due_at->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Returned on</p>
                    <p class="text-sm font-medium text-gray-800 mt-0.5">
                        {{ $fine->transaction->returned_at?->format('d M Y') ?? '—' }}
                    </p>
                </div>
            </div>

            <div class="mt-5 pt-5 border-t border-gray-100 grid grid-cols-3 gap-4">
                <div class="bg-gray-50 rounded-lg p-3 text-center">
                    <p class="text-xs text-gray-500">Days overdue</p>
                    <p class="text-xl font-bold text-gray-800 mt-1">{{ $fine->days_overdue }}</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-3 text-center">
                    <p class="text-xs text-gray-500">Rate / day</p>
                    <p class="text-xl font-bold text-gray-800 mt-1">₹{{ $fine->per_day_amount }}</p>
                </div>
                <div class="bg-amber-50 rounded-lg p-3 text-center">
                    <p class="text-xs text-amber-600">Total fine</p>
                    <p class="text-xl font-bold text-amber-700 mt-1">₹{{ $fine->total_amount }}</p>
                </div>
            </div>

            @if($fine->waived_amount > 0)
                <div class="mt-3 bg-blue-50 border border-blue-100 rounded-lg p-4 space-y-1">
                    <p class="text-xs font-medium text-blue-700">Waiver applied</p>
                    <p class="text-xs text-blue-600">
                        ₹{{ $fine->waived_amount }} waived
                        @if($fine->waivedBy) by {{ $fine->waivedBy->name }} @endif
                        @if($fine->waived_reason) — "{{ $fine->waived_reason }}" @endif
                    </p>
                </div>
            @endif

            <div class="mt-4 flex items-center justify-between bg-gray-50 rounded-lg px-4 py-3">
                <p class="text-sm font-medium text-gray-700">Payable Amount</p>
                <p class="text-lg font-bold {{ $fine->payable_amount > 0 ? 'text-red-600' : 'text-green-600' }}">
                    ₹{{ $fine->payable_amount }}
                </p>
            </div>
        </div>

        {{-- Payment info --}}
        @if($fine->payment)
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <h3 class="font-semibold text-gray-800 mb-3">Payment Record</h3>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div><p class="text-xs text-gray-500">Gateway</p><p class="font-medium text-gray-800">{{ ucfirst($fine->payment->gateway) }}</p></div>
                    <div><p class="text-xs text-gray-500">Amount paid</p><p class="font-medium text-gray-800">₹{{ $fine->payment->amount }}</p></div>
                    <div><p class="text-xs text-gray-500">Paid on</p><p class="font-medium text-gray-800">{{ $fine->payment->paid_at?->format('d M Y, h:i A') ?? '—' }}</p></div>
                    <div><p class="text-xs text-gray-500">Status</p>
                        <x-badge color="{{ $fine->payment->status === 'paid' ? 'green' : 'amber' }}">{{ $fine->payment->status }}</x-badge>
                    </div>
                </div>
            </div>
        @endif

        {{-- Actions --}}
        @if($fine->isPending())
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                {{-- Pay --}}
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <h3 class="font-semibold text-gray-800 mb-3">Mark as Paid</h3>
                    <form method="POST" action="{{ route('admin.fines.pay', $fine) }}" class="space-y-3">
                        @csrf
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
                                class="w-full bg-green-600 text-white py-2 rounded-lg text-sm font-medium hover:bg-green-700 transition-colors">
                            Collect ₹{{ $fine->payable_amount }}
                        </button>
                    </form>
                </div>

                {{-- Waive --}}
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <h3 class="font-semibold text-gray-800 mb-3">Apply Waiver</h3>
                    <form method="POST" action="{{ route('admin.fines.waive', $fine) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Waive Amount (₹) *</label>
                            <input type="number" name="amount" step="0.01" min="0.01"
                                   max="{{ $fine->total_amount }}" required
                                   placeholder="Max ₹{{ $fine->total_amount }}"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Reason</label>
                            <input type="text" name="reason" placeholder="Optional reason…"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <button type="submit"
                                class="w-full bg-indigo-600 text-white py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
                            Apply Waiver
                        </button>
                    </form>
                </div>
            </div>
        @endif

    </div>
@endsection
