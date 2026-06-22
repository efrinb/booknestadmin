@extends('layouts.admin')
@section('title', 'Pending Book Scans')
@section('page-title', 'Pending Book Scans')

@section('content')
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 font-semibold text-gray-700">Book Details</th>
                        <th class="px-6 py-4 font-semibold text-gray-700">Barcode/ISBN</th>
                        <th class="px-6 py-4 font-semibold text-gray-700">Scanned At</th>
                        <th class="px-6 py-4 font-semibold text-gray-700 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($pendingBooks as $pending)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if($pending->cover_url)
                                        <img src="{{ $pending->cover_url }}" class="w-10 h-14 object-cover rounded shadow-sm">
                                    @else
                                        <div class="w-10 h-14 bg-gray-100 rounded flex items-center justify-center">
                                            <i class="fas fa-book text-gray-400"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-medium text-gray-900">{{ $pending->title }}</div>
                                        <div class="text-xs text-gray-500">{{ $pending->author }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-gray-600">
                                {{ $pending->barcode }}
                            </td>
                            <td class="px-6 py-4 text-gray-500">
                                {{ $pending->created_at->diffForHumans() }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    @if($pending->is_already_added)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 mr-2">
                                            Already Added
                                        </span>
                                    @endif
                                    
                                    <a href="{{ route('admin.books.create', ['pending_id' => $pending->id]) }}" 
                                       class="bg-indigo-600 text-white px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-indigo-700">
                                        Review & Save
                                    </a>
                                    <form method="POST" action="{{ route('admin.pending-books.destroy', $pending->id) }}" onsubmit="return confirm('Discard this redundant scan?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-gray-100 text-gray-600 px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-gray-200">
                                            Discard
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-qrcode text-4xl mb-3 block opacity-20"></i>
                                No pending scans found. Use the mobile app to scan new books.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
