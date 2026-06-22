@extends('layouts.admin')
@section('title', 'Fines')
@section('page-title', 'Fine Management')

@section('content')
    <div class="space-y-4 pt-2">
        <form method="GET" class="flex gap-3">
            <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">All statuses</option>
                @foreach(['pending','partial','paid','waived'] as $s)
                    <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <button class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium">Filter</button>
        </form>

        <x-table :headers="['Member', 'Book', 'Days Overdue', 'Total', 'Waived', 'Payable', 'Status', '']">
            @forelse($fines as $fine)
                @php
                    $sc = ['pending' => 'amber', 'partial' => 'blue', 'paid' => 'green', 'waived' => 'gray'];
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-4">
                        <p class="text-sm font-medium text-gray-900">{{ $fine->user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $fine->user->email }}</p>
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-700">{{ $fine->transaction->bookCopy->book->title }}</td>
                    <td class="px-5 py-4 text-sm text-gray-800">{{ $fine->days_overdue }}d</td>
                    <td class="px-5 py-4 text-sm text-gray-800">₹{{ $fine->total_amount }}</td>
                    <td class="px-5 py-4 text-sm text-gray-500">₹{{ $fine->waived_amount }}</td>
                    <td class="px-5 py-4 text-sm font-semibold text-gray-900">₹{{ $fine->payable_amount }}</td>
                    <td class="px-5 py-4">
                        <x-badge color="{{ $sc[$fine->status] ?? 'gray' }}">{{ $fine->status }}</x-badge>
                    </td>
                    <td class="px-5 py-4">
                        @if($fine->isPending())
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('admin.fines.pay', $fine) }}">
                                    @csrf
                                    <input type="hidden" name="gateway" value="cash">
                                    <button class="text-xs bg-green-100 text-green-700 px-2.5 py-1 rounded-lg hover:bg-green-200">Pay</button>
                                </form>
                                <a href="{{ route('admin.fines.show', $fine) }}"
                                   class="text-xs text-indigo-600 hover:underline">Waive</a>
                            </div>
                        @else
                            <span class="text-xs text-gray-400">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-5 py-8 text-center text-sm text-gray-400">No fines found.</td></tr>
            @endforelse
        </x-table>
        <div>{{ $fines->withQueryString()->links() }}</div>
    </div>
@endsection
