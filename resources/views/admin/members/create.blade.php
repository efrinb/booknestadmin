@extends('layouts.admin')
@section('title', 'Register Member')
@section('page-title', 'Register Member')

@section('header-actions')
    <a href="{{ route('admin.members.index') }}"
       class="text-sm text-gray-500 hover:text-gray-700">← Back to Members</a>
@endsection

@section('content')
    <div class="max-w-2xl pt-2">
        <form method="POST" action="{{ route('admin.members.store') }}">
            @csrf
            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-5">
                <h3 class="font-semibold text-gray-800">Personal Details</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('name') border-red-400 @enderror">
                        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('email') border-red-400 @enderror">
                        @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone') }}"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                        <textarea name="address" rows="2"
                                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('address') }}</textarea>
                    </div>
                </div>

                <hr class="border-gray-100">
                <h3 class="font-semibold text-gray-800">ID Proof</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ID Type</label>
                        <select name="id_proof_type"
                                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">Select type</option>
                            @foreach(['Aadhaar', 'PAN', 'Passport', 'Voter ID', 'Driving Licence', 'Student ID'] as $type)
                                <option value="{{ $type }}" {{ old('id_proof_type') == $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ID Number</label>
                        <input type="text" name="id_proof_number" value="{{ old('id_proof_number') }}"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <hr class="border-gray-100">
                <h3 class="font-semibold text-gray-800">Subscription (Optional)</h3>
                <p class="text-xs text-gray-500 -mt-3">You can assign a plan now or later from the member profile.</p>

                @if($plans->count())
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @foreach($plans as $plan)
                            <label class="relative flex flex-col gap-1 border border-gray-200 rounded-xl p-4 cursor-pointer hover:border-indigo-400 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50 transition-colors">
                                <input type="radio" name="subscription_id" value="{{ $plan->id }}"
                                       class="absolute top-3 right-3 accent-indigo-600"
                                    {{ old('subscription_id') == $plan->id ? 'checked' : '' }}>
                                <span class="text-sm font-semibold text-gray-800">{{ $plan->name }}</span>
                                <span class="text-xs text-gray-500">₹{{ number_format($plan->price, 2) }} · {{ $plan->duration_days }}d</span>
                                <span class="text-xs text-gray-400">{{ $plan->max_books }} books · ₹{{ $plan->fine_per_day }}/day fine</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-400">No active plans. <a href="{{ route('admin.subscriptions.index') }}" class="text-indigo-600 hover:underline">Create one first.</a></p>
                @endif
            </div>

            <div class="flex items-center gap-3 mt-4">
                <button type="submit"
                        class="bg-indigo-600 text-white px-6 py-2.5 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
                    Register Member
                </button>
                <a href="{{ route('admin.members.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
            </div>
        </form>
    </div>
@endsection
