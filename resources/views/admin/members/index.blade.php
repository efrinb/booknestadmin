@extends('layouts.admin')
@section('title', 'Members')
@section('page-title', 'Members')

@section('header-actions')
    <a href="{{ route('admin.members.create') }}"
       class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700">
        + Register Member
    </a>
@endsection

@section('content')
    <div class="space-y-4 pt-2">
        <form method="GET" class="flex gap-3">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Name, email, phone, barcode…"
                   class="flex-1 border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <button class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium">Search</button>
        </form>

        <x-table :headers="['Member', 'Barcode', 'Phone', 'Subscription', 'Borrowed', 'Status', '']">
            @forelse($members as $member)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-4">
                        <p class="text-sm font-medium text-gray-900">{{ $member->name }}</p>
                        <p class="text-xs text-gray-500">{{ $member->email }}</p>
                    </td>
                    <td class="px-5 py-4 font-mono text-sm text-gray-600">{{ $member->barcode ?? '—' }}</td>
                    <td class="px-5 py-4 text-sm text-gray-600">{{ $member->phone ?? '—' }}</td>
                    <td class="px-5 py-4">
                        @if($member->activeSubscription)
                            <x-badge color="green">{{ $member->activeSubscription->subscription->name }}</x-badge>
                            <p class="text-xs text-gray-400 mt-0.5">Expires {{ $member->activeSubscription->expires_at->toDateString() }}</p>
                        @else
                            <x-badge color="gray">None</x-badge>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-800">
                        {{ $member->activeSubscription?->books_borrowed ?? 0 }} /
                        {{ $member->activeSubscription?->subscription?->max_books ?? '—' }}
                    </td>
                    <td class="px-5 py-4">
                        <x-badge color="{{ $member->is_active ? 'green' : 'red' }}">
                            {{ $member->is_active ? 'Active' : 'Inactive' }}
                        </x-badge>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex gap-3">
                            <a href="{{ route('admin.members.show', $member) }}"
                               class="text-xs text-indigo-600 hover:underline">View</a>
                            <a href="{{ route('admin.members.edit', $member) }}"
                               class="text-xs text-gray-600 hover:underline">Edit</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-8 text-center text-sm text-gray-400">No members found.</td></tr>
            @endforelse
        </x-table>
        <div>{{ $members->withQueryString()->links() }}</div>
    </div>
@endsection
