@extends('layouts.admin')
@section('title', 'Transaction #' . $transaction->id)
@section('page-title', 'Transaction Detail')

@section('header-actions')
    <a href="{{ route('admin.transactions.index') }}"
       class="text-sm text-gray-500 hover:text-gray-700">← Back to Transactions</a>
@endsection

@section('content')
    <div class="max-w-3xl pt-2 space-y-5">

        {{-- Status banner --}}
        @php
            $banners = [
                'issued'   => ['bg-blue-50 border-blue-200', 'text-blue-700'],
                'returned' => ['bg-green-50 border-green-200', 'text-green-700'],
                'overdue'  => ['bg-red-50 border-red-200', 'text-red-700'],
                'lost'     => ['bg-gray-50 border-gray-200', 'text-gray-600'],
            ];
            [$bannerBg, $bannerText] = $banners[$transaction->status] ?? ['bg-gray-50 border-gray-200', 'text-gray-600'];
        @endphp
        <div class="border rounded-xl px-5 py-3 flex items-center justify-between {{ $bannerBg }}">
            <div>
            <span class="text-xs font-medium {{ $bannerText }} uppercase tracking-wide">
                {{ $transaction->status }}
            </span>
                <span class="text-xs text-gray-400 ml-3">Transaction #{{ $transaction->id }}</span>
            </div>
            <span class="text-xs text-gray-400">{{ $transaction->created_at->format('d M Y, h:i A') }}</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

            {{-- Book --}}
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Book</p>
                <p class="text-base font-semibold text-gray-900">{{ $transaction->bookCopy->book->title }}</p>
                <p class="text-sm text-gray-500 mt-0.5">{{ $transaction->bookCopy->book->author }}</p>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <div>
                        <p class="text-xs text-gray-400">Copy barcode</p>
                        <p class="text-sm font-mono text-gray-700">{{ $transaction->bookCopy->barcode }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400">Condition</p>
                        <p class="text-sm text-gray-700">{{ ucfirst($transaction->bookCopy->condition) }}</p>
                    </div>
                    @if($transaction->bookCopy->rack_location)
                        <div>
                            <p class="text-xs text-gray-400">Rack</p>
                            <p class="text-sm text-gray-700">{{ $transaction->bookCopy->rack_location }}</p>
                        </div>
                    @endif
                    @if($transaction->bookCopy->book->isbn)
                        <div>
                            <p class="text-xs text-gray-400">ISBN</p>
                            <p class="text-sm font-mono text-gray-700">{{ $transaction->bookCopy->book->isbn }}</p>
                        </div>
                    @endif
                </div>
                <a href="{{ route('admin.books.show', $transaction->bookCopy->book) }}"
                   class="inline-block mt-3 text-xs text-indigo-600 hover:underline">View book →</a>
            </div>

            {{-- Member --}}
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Member</p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold flex-shrink-0">
                        {{ strtoupper(substr($transaction->user->name, 0, 1)) }}
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">{{ $transaction->user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $transaction->user->email }}</p>
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <div>
                        <p class="text-xs text-gray-400">Member barcode</p>
                        <p class="text-sm font-mono text-gray-700">{{ $transaction->user->barcode ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400">Subscription</p>
                        <p class="text-sm text-gray-700">{{ $transaction->userSubscription->subscription->name }}</p>
                    </div>
                </div>
                <a href="{{ route('admin.members.show', $transaction->user) }}"
                   class="inline-block mt-3 text-xs text-indigo-600 hover:underline">View member →</a>
            </div>
        </div>

        {{-- Timeline --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-4">Timeline</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="flex flex-col gap-0.5">
                    <p class="text-xs text-gray-400">Issued on</p>
                    <p class="text-sm font-medium text-gray-800">{{ $transaction->issued_at->format('d M Y') }}</p>
                    <p class="text-xs text-gray-400">{{ $transaction->issued_at->format('h:i A') }}</p>
                    @if($transaction->issuedBy)
                        <p class="text-xs text-gray-400 mt-1">by {{ $transaction->issuedBy->name }}</p>
                    @endif
                </div>

                <div class="flex flex-col gap-0.5">
                    <p class="text-xs text-gray-400">Due on</p>
                    <p class="text-sm font-medium {{ $transaction->due_at->isPast() && $transaction->status !== 'returned' ? 'text-red-600' : 'text-gray-800' }}">
                        {{ $transaction->due_at->format('d M Y') }}
                    </p>
                    @if($transaction->due_at->isPast() && $transaction->status !== 'returned')
                        <p class="text-xs text-red-500">{{ $transaction->due_at->diffInDays(now()) }} day(s) overdue</p>
                    @elseif($transaction->status !== 'returned')
                        <p class="text-xs text-gray-400">{{ now()->diffInDays($transaction->due_at) }} day(s) remaining</p>
                    @endif
                </div>

                <div class="flex flex-col gap-0.5">
                    <p class="text-xs text-gray-400">Returned on</p>
                    @if($transaction->returned_at)
                        <p class="text-sm font-medium text-green-700">{{ $transaction->returned_at->format('d M Y') }}</p>
                        <p class="text-xs text-gray-400">{{ $transaction->returned_at->format('h:i A') }}</p>
                        @if($transaction->returnedTo)
                            <p class="text-xs text-gray-400 mt-1">to {{ $transaction->returnedTo->name }}</p>
                        @endif
                    @else
                        <p class="text-sm text-gray-400">Not yet returned</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Fine --}}
        @if($transaction->fine)
            @php
                $fine = $transaction->fine;
                $sc   = ['pending' => 'amber', 'partial' => 'blue', 'paid' => 'green', 'waived' => 'gray'];
            @endphp
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <div class="flex items-center justify-between mb-4">
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Fine</p>
                    <x-badge color="{{ $sc[$fine->status] ?? 'gray' }}">{{ ucfirst($fine->status) }}</x-badge>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-gray-50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500">Days overdue</p>
                        <p class="text-xl font-bold text-gray-800">{{ $fine->days_overdue }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500">Rate / day</p>
                        <p class="text-xl font-bold text-gray-800">₹{{ $fine->per_day_amount }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500">Total</p>
                        <p class="text-xl font-bold text-gray-800">₹{{ $fine->total_amount }}</p>
                    </div>
                    <div class="bg-{{ $fine->payable_amount > 0 ? 'amber' : 'green' }}-50 rounded-lg p-3 text-center">
                        <p class="text-xs text-{{ $fine->payable_amount > 0 ? 'amber' : 'green' }}-600">Payable</p>
                        <p class="text-xl font-bold text-{{ $fine->payable_amount > 0 ? 'amber' : 'green' }}-700">
                            ₹{{ $fine->payable_amount }}
                        </p>
                    </div>
                </div>

                @if($fine->waived_amount > 0)
                    <div class="mt-3 bg-blue-50 border border-blue-100 rounded-lg px-4 py-2.5 text-xs text-blue-700">
                        ₹{{ $fine->waived_amount }} waived
                        @if($fine->waivedBy) by {{ $fine->waivedBy->name }}@endif
                        @if($fine->waived_reason) — "{{ $fine->waived_reason }}"@endif
                    </div>
                @endif

                @if($fine->payment)
                    <div class="mt-3 flex items-center justify-between bg-green-50 border border-green-100 rounded-lg px-4 py-2.5">
                <span class="text-xs text-green-700">
                    Paid via {{ ucfirst($fine->payment->gateway) }}
                    on {{ $fine->payment->paid_at?->format('d M Y') }}
                </span>
                        <span class="text-sm font-semibold text-green-700">₹{{ $fine->payment->amount }}</span>
                    </div>
                @endif

                @if($fine->isPending())
                    <div class="mt-4 flex gap-3">
                        <a href="{{ route('admin.fines.show', $fine) }}"
                           class="flex-1 text-center bg-indigo-600 text-white py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
                            Manage Fine
                        </a>
                    </div>
                @endif
            </div>
        @elseif($transaction->status === 'returned')
            <div class="bg-green-50 border border-green-200 rounded-xl px-5 py-3 text-sm text-green-700">
                Returned on time — no fine generated.
            </div>
        @endif

        {{-- Notes --}}
        @if($transaction->notes)
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">Notes</p>
                <p class="text-sm text-gray-700">{{ $transaction->notes }}</p>
            </div>
        @endif

    </div>
@endsection
