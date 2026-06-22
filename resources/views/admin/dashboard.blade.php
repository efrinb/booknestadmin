@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="space-y-6 pt-2">

        {{-- Stats row --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <x-stat-card label="Total Books"        color="indigo" value="{{ $stats['books'] }}"
                         icon='<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>'/>

            <x-stat-card label="Active Members"     color="green"  value="{{ $stats['members'] }}"
                         icon='<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>'/>

            <x-stat-card label="Issued Today"       color="blue"   value="{{ $stats['issued_today'] }}"
                         icon='<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>'/>

            <x-stat-card label="Pending Fines"      color="red"    value="₹{{ number_format($stats['pending_fines'], 2) }}"
                         sub="{{ $stats['overdue_count'] }} overdue book(s)"
                         icon='<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'/>
        </div>

        {{-- Quick scan panel --}}
        <div class="bg-indigo-600 rounded-2xl p-6 flex items-center justify-between">
            <div>
                <h3 class="text-white font-semibold text-lg">Issue or Return a Book</h3>
                <p class="text-indigo-200 text-sm mt-1">Scan member card + book barcode to issue. Scan book barcode only to return.</p>
            </div>
            <a href="{{ route('admin.transactions.scan') }}"
               class="shrink-0 bg-white text-indigo-700 font-semibold px-5 py-2.5 rounded-xl text-sm hover:bg-indigo-50 transition-colors">
                Open Scanner
            </a>
        </div>

        {{-- Two column: overdue + recent --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- Overdue --}}
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800">Overdue Books</h3>
                    <a href="{{ route('admin.transactions.index', ['status' => 'overdue']) }}"
                       class="text-xs text-indigo-600 hover:underline">View all</a>
                </div>
                <div class="divide-y divide-gray-50">
                    @forelse($overdue as $tx)
                        <div class="px-5 py-3 flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $tx->bookCopy->book->title }}</p>
                                <p class="text-xs text-gray-500">{{ $tx->user->name }} · due {{ $tx->due_at->diffForHumans() }}</p>
                            </div>
                            <x-badge color="red">{{ $tx->due_at->diffInDays(now()) }}d late</x-badge>
                        </div>
                    @empty
                        <p class="px-5 py-4 text-sm text-gray-400">No overdue books.</p>
                    @endforelse
                </div>
            </div>

            {{-- Recent transactions --}}
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800">Recent Transactions</h3>
                    <a href="{{ route('admin.transactions.index') }}"
                       class="text-xs text-indigo-600 hover:underline">View all</a>
                </div>
                <div class="divide-y divide-gray-50">
                    @forelse($recent as $tx)
                        <div class="px-5 py-3 flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-800">{{ $tx->bookCopy->book->title }}</p>
                                <p class="text-xs text-gray-500">{{ $tx->user->name }} · {{ $tx->issued_at->diffForHumans() }}</p>
                            </div>
                            @php
                                $colors = ['issued' => 'blue', 'returned' => 'green', 'overdue' => 'red', 'lost' => 'gray'];
                            @endphp
                            <x-badge color="{{ $colors[$tx->status] ?? 'gray' }}">{{ $tx->status }}</x-badge>
                        </div>
                    @empty
                        <p class="px-5 py-4 text-sm text-gray-400">No recent activity.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
@endsection
