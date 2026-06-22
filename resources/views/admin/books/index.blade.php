@extends('layouts.admin')
@section('title', 'Books')
@section('page-title', 'Book Catalogue')

@section('header-actions')
    <a href="{{ route('admin.books.create') }}"
       class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
        + Add Book
    </a>
@endsection

@section('content')
    <div class="space-y-4 pt-2">

        {{-- Search bar --}}
        <form method="GET" class="flex gap-3">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Search title, author, ISBN…"
                   class="flex-1 border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <select name="genre" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">All genres</option>
                @foreach($genres as $genre)
                    <option value="{{ $genre }}" {{ request('genre') == $genre ? 'selected' : '' }}>{{ $genre }}</option>
                @endforeach
            </select>
            <button class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700">
                Search
            </button>
        </form>

        <x-table :headers="['Title / Author', 'ISBN', 'Genre', 'Copies', 'Available', 'Status', '']">
            @forelse($books as $book)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            @if($book->cover_url)
                                <img src="{{ $book->cover_url }}" class="w-10 h-14 object-cover rounded shadow-sm">
                            @else
                                <div class="w-10 h-14 bg-gray-100 rounded flex items-center justify-center">
                                    <i class="fas fa-book text-gray-400"></i>
                                </div>
                            @endif
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $book->title }}</p>
                                <p class="text-xs text-gray-500">{{ $book->author }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-600 font-mono">{{ $book->isbn ?? '—' }}</td>
                    <td class="px-5 py-4 text-sm text-gray-600">{{ $book->genre ?? '—' }}</td>
                    <td class="px-5 py-4 text-sm text-gray-800 font-medium">{{ $book->total_copies }}</td>
                    <td class="px-5 py-4">
                        <x-badge color="{{ $book->available_copies > 0 ? 'green' : 'red' }}">
                            {{ $book->available_copies }}
                        </x-badge>
                    </td>
                    <td class="px-5 py-4">
                        <x-badge color="{{ $book->is_active ? 'green' : 'gray' }}">
                            {{ $book->is_active ? 'Active' : 'Inactive' }}
                        </x-badge>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <a href="{{ route('admin.books.show', $book) }}"
                               class="text-xs text-indigo-600 hover:underline">Copies</a>
                            <a href="{{ route('admin.books.edit', $book) }}"
                               class="text-xs text-gray-600 hover:underline">Edit</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-5 py-8 text-center text-sm text-gray-400">
                        No books found. <a href="{{ route('admin.books.create') }}" class="text-indigo-600 hover:underline">Add one.</a>
                    </td>
                </tr>
            @endforelse
        </x-table>

        <div>{{ $books->withQueryString()->links() }}</div>
    </div>
@endsection
