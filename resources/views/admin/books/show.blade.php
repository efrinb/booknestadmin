@extends('layouts.admin')
@section('title', 'Book Copies')
@section('page-title', $book->title)

@section('header-actions')
    <a href="{{ route('admin.books.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Back</a>
@endsection

@section('content')
    <div class="space-y-6 pt-2">
        {{-- Book summary --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5 flex items-start gap-5">
            <div class="flex-1 grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div><p class="text-xs text-gray-500">Author</p><p class="text-sm font-medium">{{ $book->author }}</p></div>
                <div><p class="text-xs text-gray-500">ISBN</p><p class="text-sm font-mono">{{ $book->isbn ?? '—' }}</p></div>
                <div><p class="text-xs text-gray-500">Total Copies</p><p class="text-sm font-medium">{{ $book->total_copies }}</p></div>
                <div><p class="text-xs text-gray-500">Available</p>
                    <x-badge color="{{ $book->available_copies > 0 ? 'green' : 'red' }}">{{ $book->available_copies }}</x-badge>
                </div>
            </div>
        </div>

        {{-- Add copy form --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <h3 class="font-semibold text-gray-800 mb-4">Add New Copy</h3>
            <form method="POST" action="{{ route('admin.books.copies.store', $book) }}"
                  class="flex flex-wrap gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Barcode</label>
                    <input type="text" name="barcode" placeholder="Auto-generated"
                           class="border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono w-48 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Condition</label>
                    <select name="condition" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @foreach(['new','good','fair','damaged'] as $c)
                            <option value="{{ $c }}">{{ ucfirst($c) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Rack</label>
                    <input type="text" name="rack_location" placeholder="e.g. A-12"
                           class="border border-gray-300 rounded-lg px-3 py-2 text-sm w-28 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <button class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 h-[38px]">
                    Add Copy
                </button>
            </form>
        </div>

        {{-- Copies table --}}
        <x-table :headers="['Barcode', 'Condition', 'Status', 'Location', 'Last Transaction', '']">
            @forelse($book->copies as $copy)
                @php
                    $statusColors = ['available' => 'green', 'issued' => 'blue', 'reserved' => 'amber', 'lost' => 'red'];
                    $condColors   = ['new' => 'green', 'good' => 'blue', 'fair' => 'amber', 'damaged' => 'red'];
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 font-mono text-sm text-gray-800">{{ $copy->barcode }}</td>
                    <td class="px-5 py-3">
                        <x-badge color="{{ $condColors[$copy->condition] ?? 'gray' }}">{{ $copy->condition }}</x-badge>
                    </td>
                    <td class="px-5 py-3">
                        <x-badge color="{{ $statusColors[$copy->status] ?? 'gray' }}">{{ $copy->status }}</x-badge>
                    </td>
                    <td class="px-5 py-3 text-sm text-gray-600">{{ $copy->rack_location ?? '—' }}</td>
                    <td class="px-5 py-3 text-sm text-gray-500">
                        @if($copy->activeTransaction)
                            {{ $copy->activeTransaction->user->name }} · due {{ $copy->activeTransaction->due_at->toDateString() }}
                        @else —
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        <form method="POST" action="{{ route('admin.books.copies.destroy', [$book, $copy]) }}"
                              onsubmit="return confirm('Remove this copy?')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-red-500 hover:underline" {{ $copy->status !== 'available' ? 'disabled' : '' }}>
                                Remove
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-gray-400">No copies yet.</td></tr>
            @endforelse
        </x-table>
    </div>
@endsection
