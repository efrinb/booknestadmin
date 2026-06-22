@extends('layouts.admin')
@section('title', 'Transactions')
@section('page-title', 'Transactions')

@section('header-actions')
    <a href="{{ route('admin.transactions.scan') }}"
       class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01
                     M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z
                     m12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1z
                     M5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
        </svg>
        Scan Issue / Return
    </a>
@endsection

@section('content')
    <div class="space-y-4 pt-2">

        {{-- Filters --}}
        <form method="GET" class="flex flex-wrap gap-3">
            <select name="status"
                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">All statuses</option>
                @foreach(['issued' => 'Issued', 'returned' => 'Returned', 'overdue' => 'Overdue', 'lost' => 'Lost'] as $val => $label)
                    <option value="{{ $val }}" {{ request('status') == $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700">
                Filter
            </button>
            @if(request('status'))
                <a href="{{ route('admin.transactions.index') }}"
                   class="text-sm text-gray-500 hover:text-gray-700 flex items-center">Clear</a>
            @endif
        </form>

        <x-table :headers="['Book / Copy', 'Member', 'Issued', 'Due', 'Returned', 'Status', 'Fine', '', '']">
            @forelse($transactions as $tx)
                @php
                    $sc = ['issued' => 'blue', 'returned' => 'green', 'overdue' => 'red', 'lost' => 'gray'];
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-4">
                        <p class="text-sm font-medium text-gray-900">{{ $tx->bookCopy->book->title }}</p>
                        <p class="text-xs text-gray-400 font-mono">{{ $tx->bookCopy->barcode }}</p>
                    </td>
                    <td class="px-5 py-4">
                        <p class="text-sm text-gray-800">{{ $tx->user->name }}</p>
                        <p class="text-xs text-gray-400">{{ $tx->user->email }}</p>
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-600">
                        {{ $tx->issued_at->format('d M Y') }}
                    </td>
                    <td class="px-5 py-4 text-sm {{ $tx->due_at->isPast() && $tx->status !== 'returned' ? 'text-red-600 font-medium' : 'text-gray-600' }}">
                        {{ $tx->due_at->format('d M Y') }}
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-500">
                        {{ $tx->returned_at?->format('d M Y') ?? '—' }}
                    </td>
                    <td class="px-5 py-4">
                        <x-badge color="{{ $sc[$tx->status] ?? 'gray' }}">{{ $tx->status }}</x-badge>
                    </td>
                    <td class="px-5 py-4">
                        @if($tx->fine)
                            <span class="text-sm font-medium text-red-600">₹{{ $tx->fine->payable_amount }}</span>
                            <x-badge color="{{ $tx->fine->status === 'paid' ? 'green' : 'amber' }}">
                                {{ $tx->fine->status }}
                            </x-badge>
                        @else
                            <span class="text-xs text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        @if($tx->fine && $tx->fine->isPending())
                            <a href="{{ route('admin.fines.show', $tx->fine) }}"
                               class="text-xs text-indigo-600 hover:underline">Fine</a>
                        @else
                            <span class="text-xs text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        <a href="{{ route('admin.transactions.show', $tx) }}"
                           class="text-xs text-gray-500 hover:text-indigo-600 hover:underline">View</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-5 py-8 text-center text-sm text-gray-400">
                        No transactions found.
                    </td>
                </tr>
            @endforelse
        </x-table>

        <div>{{ $transactions->withQueryString()->links() }}</div>
    </div>
@endsection
