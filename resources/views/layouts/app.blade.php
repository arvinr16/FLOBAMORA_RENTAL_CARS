<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Rental Mobil Flobamora Jogja — Sewa Mobil & Tour Yogyakarta')</title>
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
<body class="min-h-screen flex flex-col">
    <header x-data="{ mobileOpen: false }"
            class="sticky top-0 z-40 bg-white/90 dark:bg-[#0D1310]/90 backdrop-blur-md border-b border-soft no-print">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0">
                    <div class="w-9 h-9 rounded-xl bg-forest-900 dark:bg-forest-700 text-white flex items-center justify-center transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l1.5-4.5A2 2 0 018.4 7h7.2a2 2 0 011.9 1.5L19 13m-14 0v5a1 1 0 001 1h1a1 1 0 001-1v-1h8v1a1 1 0 001 1h1a1 1 0 001-1v-5m-14 0h14M7.5 16h.01M16.5 16h.01" />
                        </svg>
                    </div>
                    <div class="leading-tight">
                        <span class="block text-base font-extrabold tracking-tight text-heading">Flobamora</span>
                        <span class="block text-[11px] font-medium text-muted">Rental &amp; Tour Jogja</span>
                    </div>
                </a>

                <nav class="hidden md:flex items-center gap-1">
                    @php
                        $navLinks = [
                            ['route' => 'home', 'label' => 'Beranda'],
                            ['route' => 'catalog', 'label' => 'Armada'],
                            ['route' => 'reviews.index', 'label' => 'Testimoni'],
                            ['route' => 'complaints.index', 'label' => 'Pengaduan'],
                        ];
                    @endphp
                    @foreach($navLinks as $item)
                        @php $isActive = request()->routeIs($item['route']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="px-3.5 py-2 text-sm font-semibold rounded-lg transition
                           {{ $isActive ? 'text-forest-900 dark:text-emerald-300 bg-forest-50 dark:bg-emerald-950/60' : 'text-muted hover:text-heading hover:bg-black/5 dark:hover:bg-white/5' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2">
                    <button type="button"
                            @click="$store.theme.toggle()"
                            class="w-9 h-9 rounded-lg border border-soft flex items-center justify-center text-muted hover:text-heading hover:bg-black/5 dark:hover:bg-white/5 transition cursor-pointer"
                            :title="$store.theme.dark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
                            aria-label="Ubah tema terang atau gelap">
                        <svg x-show="!$store.theme.dark" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                        </svg>
                        <svg x-show="$store.theme.dark" x-cloak class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </button>

                    <div class="hidden md:flex items-center gap-2">
                        @auth
                            @if(auth()->user()->isStaff())
                                <a href="{{ route('admin.dashboard') }}" class="btn-primary px-3.5 py-2 text-xs sm:text-sm">
                                    Panel {{ auth()->user()->isOwner() ? 'Owner' : 'Admin' }}
                                </a>
                            @else
                                <a href="{{ route('account.index') }}" class="btn-primary px-3.5 py-2 text-xs sm:text-sm">
                                    <span>{{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}</span>
                                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-white/15">
                                        {{ number_format(auth()->user()->loyalty_points, 0, ',', '.') }} Pt
                                    </span>
                                </a>
                            @endif
                            <form method="POST" action="{{ route('auth.logout') }}">
                                @csrf
                                <button type="submit" class="btn-secondary px-3 py-2 text-xs sm:text-sm cursor-pointer">
                                    Keluar
                                </button>
                            </form>
                        @else
                            <a href="{{ route('auth.index', ['tab' => 'login']) }}" class="btn-secondary px-3.5 py-2 text-xs sm:text-sm">
                                Masuk
                            </a>
                            <a href="{{ route('auth.index', ['tab' => 'register']) }}" class="btn-primary px-3.5 py-2 text-xs sm:text-sm">
                                Daftar
                            </a>
                        @endauth
                    </div>

                    <button @click="mobileOpen = !mobileOpen" type="button"
                            class="md:hidden w-9 h-9 rounded-lg border border-soft flex items-center justify-center text-heading hover:bg-black/5 dark:hover:bg-white/5"
                            aria-label="Menu">
                        <svg x-show="!mobileOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <svg x-show="mobileOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div x-show="mobileOpen" x-cloak x-transition
             class="md:hidden bg-white dark:bg-[#151E1A] border-t border-soft px-4 py-4 space-y-1.5 shadow-lg">
            @foreach($navLinks as $item)
                @php $isActive = request()->routeIs($item['route']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="block px-3.5 py-2.5 rounded-lg text-sm font-semibold
                   {{ $isActive ? 'bg-forest-100 dark:bg-emerald-950 text-forest-900 dark:text-emerald-300' : 'text-body hover:bg-black/5 dark:hover:bg-white/5' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
            <a href="{{ route('booking.create') }}"
               class="block px-3.5 py-2.5 rounded-lg text-sm font-semibold text-forest-900 dark:text-emerald-300">
                Booking Online
            </a>
            <div class="pt-3 mt-2 border-t border-soft flex gap-2">
                @auth
                    <a href="{{ auth()->user()->isStaff() ? route('admin.dashboard') : route('account.index') }}"
                       class="btn-primary flex-1 py-2.5 text-sm">
                        {{ auth()->user()->isStaff() ? 'Dashboard' : 'Akun Saya' }}
                    </a>
                    <form method="POST" action="{{ route('auth.logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="btn-secondary w-full py-2.5 text-sm">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('auth.index', ['tab' => 'login']) }}" class="btn-secondary flex-1 py-2.5 text-sm">Masuk</a>
                    <a href="{{ route('auth.index', ['tab' => 'register']) }}" class="btn-primary flex-1 py-2.5 text-sm">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    @if(session('success') || session('error') || $errors->any())
        <div class="max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-5 no-print" x-data="{ show: true }" x-show="show">
            @if(session('success'))
                <div class="flex items-center justify-between gap-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-900 dark:text-emerald-100">
                    <span class="font-medium">{{ session('success') }}</span>
                    <button @click="show = false" class="text-lg leading-none cursor-pointer">&times;</button>
                </div>
            @endif
            @if(session('error'))
                <div class="flex items-center justify-between gap-3 rounded-xl bg-red-50 dark:bg-red-950/70 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-900 dark:text-red-100">
                    <span class="font-medium">{{ session('error') }}</span>
                    <button @click="show = false" class="text-lg leading-none cursor-pointer">&times;</button>
                </div>
            @endif
            @if($errors->any())
                <div class="rounded-xl bg-red-50 dark:bg-red-950/70 border border-red-200 dark:border-red-800 px-4 py-3 text-xs sm:text-sm text-red-900 dark:text-red-100 mt-2">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-soft bg-white dark:bg-[#111915] mt-20 no-print">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-1.5 max-w-md">
                    <p class="font-extrabold text-sm text-heading">Rental Mobil Flobamora Jogja</p>
                    <p class="text-xs text-muted leading-relaxed">
                        Pucanganom RT.08/RW.27, Wedomartani, Ngemplak, Sleman, DIY 55584 • Buka 06.00–22.00 WIB
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-5 text-xs font-semibold text-muted">
                    <a href="{{ route('catalog') }}" class="hover:text-heading transition">Armada</a>
                    <a href="{{ route('booking.create') }}" class="hover:text-heading transition">Booking</a>
                    <a href="{{ route('reviews.index') }}" class="hover:text-heading transition">Testimoni</a>
                    <a href="{{ route('complaints.index') }}" class="hover:text-heading transition">Pengaduan</a>
                </div>
            </div>
            <div class="mt-6 pt-5 border-t border-soft flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-muted">
                <span>&copy; {{ date('Y') }} Rental Mobil Flobamora Jogja.</span>
                <span class="font-mono">-7.7289° S, 110.4214° E</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
