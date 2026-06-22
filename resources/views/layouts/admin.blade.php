<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — {{ auth()->user()->library->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            color: #4b5563;
            text-decoration: none;
            transition: background 0.15s, color 0.15s;
            white-space: nowrap;
            overflow: hidden;
        }
        .sidebar-link:hover {
            background: #eef2ff;
            color: #4338ca;
        }
        .sidebar-link.active {
            background: #eef2ff;
            color: #4338ca;
        }
        .sidebar-link svg {
            flex-shrink: 0;
            width: 18px;
            height: 18px;
        }
        .sidebar-label {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: opacity 0.2s, width 0.2s;
        }

        /* Collapsed sidebar hides labels */
        .sidebar-collapsed .sidebar-label { opacity: 0; width: 0; }
        .sidebar-collapsed { width: 60px !important; }
        .sidebar-expanded { width: 220px; }

        #qr-reader video { border-radius: 8px; }
        #qr-reader__scan_region { border-radius: 8px; }
    </style>
    @stack('styles')
</head>
<body class="h-full flex" 
      x-data="{ 
          sidebarOpen: true, 
          pendingCount: 0,
          fetchPendingCount() {
              fetch('{{ route('admin.pending-books.count') }}')
                  .then(response => response.json())
                  .then(data => {
                      this.pendingCount = data.count;
                  })
                  .catch(e => console.error('Failed to fetch pending count'));
          }
      }" 
      x-init="fetchPendingCount(); setInterval(() => fetchPendingCount(), 30000)">

{{-- Sidebar --}}
<aside :class="sidebarOpen ? 'sidebar-expanded' : 'sidebar-collapsed'"
       class="flex-shrink-0 bg-white border-r border-gray-200 flex flex-col transition-all duration-300 h-screen sticky top-0 overflow-hidden">

    {{-- Logo + Toggle --}}
    <div class="h-14 flex items-center justify-between px-3 border-b border-gray-100 flex-shrink-0">
        <span x-show="sidebarOpen" x-cloak
              class="font-bold text-indigo-700 text-base truncate ml-1">
            {{ auth()->user()->library->name }}
        </span>
        <button @click="sidebarOpen = !sidebarOpen"
                class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-500 flex-shrink-0 ml-auto">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    {{-- Nav --}}
    <nav class="flex-1 p-2 space-y-0.5 overflow-y-auto overflow-x-hidden">
        @php
            $links = [
                ['route' => 'admin.dashboard',     'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard'],
                ['route' => 'admin.books.index',   'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', 'label' => 'Books'],
                ['route' => 'admin.members.index', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0', 'label' => 'Members'],
                ['route' => 'admin.subscriptions.index', 'icon' => 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z', 'label' => 'Subscriptions'],
                ['route' => 'admin.transactions.index', 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4', 'label' => 'Transactions'],
                ['route' => 'admin.fines.index',   'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'label' => 'Fines'],
                ['route' => 'admin.pending-books.index', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01', 'label' => 'Pending Scans'],
            ];
        @endphp

        @foreach($links as $link)
            <a href="{{ route($link['route']) }}"
               class="sidebar-link {{ request()->routeIs($link['route'] . '*') ? 'active' : '' }}"
               title="{{ $link['label'] }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $link['icon'] }}"/>
                </svg>
                <span class="sidebar-label" x-show="sidebarOpen">{{ $link['label'] }}</span>
                <template x-if="'{{ $link['route'] }}' === 'admin.pending-books.index' && pendingCount > 0">
                    <span x-show="sidebarOpen" class="ml-auto bg-red-100 text-red-600 text-[10px] font-bold px-1.5 py-0.5 rounded-full" x-text="pendingCount"></span>
                </template>
            </a>
        @endforeach
    </nav>

    {{-- User footer --}}
    <div class="p-2 border-t border-gray-100 flex-shrink-0">
        <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-gray-50 transition-colors group">
            <div class="w-7 h-7 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold text-xs flex-shrink-0 group-hover:bg-indigo-200 transition-colors">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div x-show="sidebarOpen" x-cloak class="min-w-0">
                <p class="text-xs font-semibold text-gray-800 truncate group-hover:text-indigo-600 transition-colors">{{ auth()->user()->name }}</p>
                <p class="text-xs text-gray-400 truncate">{{ auth()->user()->role }}</p>
            </div>
        </a>
        <form method="POST" action="{{ route('admin.logout') }}" class="mt-1">
            @csrf
            <button class="sidebar-link text-red-500 hover:text-red-600 hover:bg-red-50 w-full" title="Logout">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span class="sidebar-label" x-show="sidebarOpen">Logout</span>
            </button>
        </form>
    </div>
</aside>

{{-- Main content --}}
<div class="flex-1 flex flex-col min-h-screen overflow-auto">

    {{-- Top bar --}}
    <header class="h-14 bg-white border-b border-gray-200 flex items-center justify-between px-6 sticky top-0 z-10">
        <h1 class="text-base font-semibold text-gray-800">@yield('page-title', 'Dashboard')</h1>
        <div class="flex items-center gap-4">
            {{-- Notification Bell --}}
            <a href="{{ route('admin.pending-books.index') }}" class="relative p-1.5 text-gray-500 hover:text-indigo-600 transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                </svg>
                <span x-show="pendingCount > 0" class="absolute top-1 right-1 flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-500"></span>
                </span>
            </a>

            <div class="flex items-center gap-2">
                @yield('header-actions')
                <a href="{{ route('admin.transactions.scan') }}"
                   class="flex items-center gap-1.5 bg-indigo-600 text-white px-3 py-1.5 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                    Scan
                </a>
            </div>
        </div>
    </header>

    {{-- Flash messages --}}
    <div class="px-6 pt-4">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
                 class="flex items-center gap-3 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg text-sm mb-4">
                <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="flex items-center gap-3 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm mb-4">
                {{ session('error') }}
            </div>
        @endif
    </div>

    {{-- Page content --}}
    <main class="flex-1 px-6 pb-8">
        @yield('content')
    </main>
</div>

@stack('scripts')
</body>
</html>
