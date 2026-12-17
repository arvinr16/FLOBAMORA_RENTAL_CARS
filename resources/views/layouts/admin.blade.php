<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard CRM — Flobamora Jogja')</title>
    <script>
        (function () {
            const saved = localStorage.getItem('flobamora-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" x-data="{ sidebarOpen: false }">
    @php
        $openTicketsBadge = \App\Models\Complaint::whereIn('status', ['baru', 'diproses', 'eskalasi_owner'])->count();
        $pendingBookingsBadge = \App\Models\Booking::where('status', 'pending')->count();
        $pendingVouchersBadge = \App\Models\LoyaltyVoucher::where('status', 'pending_admin')->count();

        $menuItems = [
            ['route' => 'admin.dashboard', 'label' => 'Ringkasan CRM', 'badge' => 0],
            ['route' => 'admin.vehicles.index', 'label' => 'Armada', 'badge' => 0],
            ['route' => 'admin.bookings.index', 'label' => 'Pemesanan', 'badge' => $pendingBookingsBadge],
            ['route' => 'admin.customers.index', 'label' => 'Pelanggan', 'badge' => 0],
            ['route' => 'admin.complaints.index', 'label' => 'Tiket Keluhan', 'badge' => $openTicketsBadge],
            ['route' => 'admin.promos.index', 'label' => 'Promo & Poin', 'badge' => $pendingVouchersBadge],
            ['route' => 'admin.reviews.index', 'label' => 'Ulasan', 'badge' => 0],
            ['route' => 'admin.reports', 'label' => 'Laporan', 'badge' => 0],
        ];
    @endphp

    <div class="min-h-screen flex">
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
             class="fixed inset-0 z-40 bg-black/50 backdrop-blur-xs lg:hidden no-print"></div>

        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 w-60 h-screen bg-white dark:bg-[#111915] border-r border-soft flex flex-col justify-between transition-transform duration-200 shrink-0 no-print">
            <div class="p-5 space-y-6 overflow-y-auto">
                <div class="flex items-center justify-between">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-forest-900 dark:bg-forest-700 text-white flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-18v6h8V3h-8z"/>
                            </svg>
                        </div>
                        <div class="leading-tight">
                            <span class="block text-sm font-extrabold text-heading">Flobamora</span>
                            <span class="block text-[11px] text-muted">{{ auth()->user()->isOwner() ? 'Owner Panel' : 'Admin Panel' }}</span>
                        </div>
                    </a>
                    <button @click="sidebarOpen = false" class="lg:hidden text-xl text-muted leading-none">&times;</button>
                </div>

                <nav class="space-y-1">
                    @foreach($menuItems as $item)
                        @php $active = request()->routeIs($item['route']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold transition
                           {{ $active ? 'bg-forest-900 dark:bg-forest-700 text-white' : 'text-muted hover:text-heading hover:bg-black/5 dark:hover:bg-white/5' }}">
                            <span class="truncate">{{ $item['label'] }}</span>
                            @if($item['badge'] > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                                    {{ $active ? 'bg-amber-400 text-forest-950' : 'bg-amber-100 dark:bg-amber-900/50 text-amber-900 dark:text-amber-200' }}">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="p-4 border-t border-soft space-y-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-forest-900 dark:bg-forest-700 text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                        {{ auth()->user()->initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-extrabold text-heading truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-muted truncate">{{ auth()->user()->isOwner() ? 'Owner' : 'Admin PIC Sleman' }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('auth.logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary w-full py-2 text-xs cursor-pointer">Keluar</button>
                </form>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 bg-white/90 dark:bg-[#0D1310]/90 backdrop-blur-md border-b border-soft px-4 sm:px-6 lg:px-8 py-3.5 no-print">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <button @click="sidebarOpen = true" type="button"
                                class="lg:hidden w-9 h-9 rounded-lg border border-soft flex items-center justify-center text-heading">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>
                        <div class="min-w-0">
                            <h1 class="text-base sm:text-lg font-extrabold text-heading truncate">@yield('page_title', 'Ringkasan CRM')</h1>
                            <p class="hidden sm:block text-xs text-muted truncate">@yield('page_subtitle', 'Garasi Wedomartani, Sleman')</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @yield('topbar_badge')
                        <button type="button"
                                @click="$store.theme.toggle()"
                                class="w-9 h-9 rounded-lg border border-soft flex items-center justify-center text-muted hover:text-heading transition cursor-pointer"
                                aria-label="Ubah tema">
                            <svg x-show="!$store.theme.dark" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                            </svg>
                            <svg x-show="$store.theme.dark" x-cloak class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                        </button>
                        <a href="{{ route('home') }}" class="btn-secondary px-3 py-2 text-xs">Website</a>
                    </div>
                </div>
            </header>

            @if(session('success') || session('error') || $errors->any())
                <div class="px-4 sm:px-6 lg:px-8 pt-4 no-print">
                    @if(session('success'))
                        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm font-medium text-emerald-900 dark:text-emerald-100">
                            {{ session('success') }}
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="rounded-xl bg-red-50 dark:bg-red-950/70 border border-red-200 dark:border-red-800 px-4 py-3 text-sm font-medium text-red-900 dark:text-red-100">
                            {{ session('error') }}
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="rounded-xl bg-red-50 dark:bg-red-950/70 border border-red-200 dark:border-red-800 px-4 py-3 text-xs text-red-900 dark:text-red-100 mt-2">
                            <ul class="list-disc list-inside">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-6xl w-full mx-auto">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
