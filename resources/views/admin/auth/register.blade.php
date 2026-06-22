<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Library Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full flex items-center justify-center px-4 py-12">

<div class="w-full max-w-lg">

    {{-- Logo / Brand --}}
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-indigo-600 mb-4">
            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                      d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13
                         C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13
                         C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13
                         C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold text-gray-900">Register Your Library</h1>
        <p class="text-sm text-gray-500 mt-1">Start managing your library with BookNest today</p>
    </div>

    {{-- Card --}}
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-8">

        {{-- Errors --}}
        @if($errors->any())
            <div class="flex items-start gap-3 bg-red-50 border border-red-200 rounded-xl px-4 py-3 mb-6">
                <svg class="w-4 h-4 text-red-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                          d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/>
                </svg>
                <p class="text-sm text-red-700">{{ $errors->first() }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('register.post') }}" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Library Section --}}
                <div class="md:col-span-2">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4 border-b pb-2">Library Details</h2>
                </div>

                <div class="md:col-span-2">
                    <label for="library_name" class="block text-sm font-medium text-gray-700 mb-1.5">Library Name</label>
                    <input type="text" id="library_name" name="library_name" value="{{ old('library_name') }}" required
                           class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>

                <div>
                    <label for="library_email" class="block text-sm font-medium text-gray-700 mb-1.5">Library Email</label>
                    <input type="email" id="library_email" name="library_email" value="{{ old('library_email') }}" required
                           class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>

                <div>
                    <label for="library_phone" class="block text-sm font-medium text-gray-700 mb-1.5">Library Phone</label>
                    <input type="text" id="library_phone" name="library_phone" value="{{ old('library_phone') }}"
                           class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>

                <div class="md:col-span-2">
                    <label for="library_address" class="block text-sm font-medium text-gray-700 mb-1.5">Address</label>
                    <textarea id="library_address" name="library_address" rows="2"
                              class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">{{ old('library_address') }}</textarea>
                </div>

                {{-- Admin Section --}}
                <div class="md:col-span-2">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4 border-b pb-2 mt-4">Admin Account</h2>
                </div>

                <div>
                    <label for="admin_name" class="block text-sm font-medium text-gray-700 mb-1.5">Admin Name</label>
                    <input type="text" id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required
                           class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>

                <div>
                    <label for="admin_email" class="block text-sm font-medium text-gray-700 mb-1.5">Admin Email</label>
                    <input type="email" id="admin_email" name="admin_email" value="{{ old('admin_email') }}" required
                           class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>

                <div>
                    <label for="admin_password" class="block text-sm font-medium text-gray-700 mb-1.5">Password</label>
                    <input type="password" id="admin_password" name="admin_password" required
                           class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>

                <div>
                    <label for="admin_password_confirmation" class="block text-sm font-medium text-gray-700 mb-1.5">Confirm Password</label>
                    <input type="password" id="admin_password_confirmation" name="admin_password_confirmation" required
                           class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>
            </div>

            {{-- Submit --}}
            <button type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold
                           py-3 px-4 rounded-xl text-sm transition-colors focus:outline-none
                           focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 mt-4">
                Create Library Account
            </button>
        </form>

        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Already have a library?
                <a href="{{ route('admin.login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Sign in</a>
            </p>
        </div>
    </div>

    {{-- Footer note --}}
    <p class="text-center text-xs text-gray-400 mt-6">
        BookNest Library Management System &copy; {{ date('Y') }}
    </p>
</div>

</body>
</html>
