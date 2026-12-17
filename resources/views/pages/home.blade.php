@extends('layouts.app')

@section('title', 'Rental Mobil Flobamora Jogja — Sewa Mobil & Tour Yogyakarta')

@section('content')
    <section class="py-10 sm:py-14 lg:py-20">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-6 space-y-6">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-forest-100 dark:bg-emerald-950/80 text-forest-900 dark:text-emerald-300 text-xs font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        {{ $totalReadyUnits }} Unit Ready • Wedomartani, Sleman
                    </span>

                    <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight text-heading leading-[1.15]">
                        Sewa Mobil &amp; Tour Jogja, Praktis Tanpa Antre Chat.
                    </h1>

                    <p class="text-sm sm:text-base text-muted leading-relaxed max-w-lg">
                        Cek ketersediaan armada secara real-time, pesan mandiri lewat web, dan nikmati poin loyalitas di setiap perjalanan Anda di Yogyakarta.
                    </p>

                    <form action="{{ route('catalog') }}" method="GET"
                          class="surface-card p-3 flex flex-col sm:flex-row gap-2.5">
                        <select name="lokasi" class="input-clean px-3 py-2.5 text-sm sm:flex-1">
                            <option value="Garasi Wedomartani, Ngemplak, Sleman">Garasi Wedomartani, Sleman</option>
                            <option value="Stasiun Tugu Yogyakarta">Stasiun Tugu Yogyakarta</option>
                            <option value="Bandara YIA Kulon Progo">Bandara YIA Kulon Progo</option>
                            <option value="Kampus UGM / UII / Area Jakal">Kampus UGM / UII / Jakal</option>
                        </select>
                        <select name="layanan" class="input-clean px-3 py-2.5 text-sm sm:w-44">
                            <option value="lepas_kunci">Lepas Kunci</option>
                            <option value="dengan_sopir">Dengan Sopir</option>
                            <option value="tour">Paket Tour</option>
                            <option value="semua">Semua Layanan</option>
                        </select>
                        <button type="submit" class="btn-primary px-5 py-2.5 text-sm shrink-0 cursor-pointer">
                            Cek Unit
                        </button>
                    </form>

                    <div class="flex flex-wrap items-center gap-x-8 gap-y-3 pt-2 text-xs sm:text-sm">
                        <div>
                            <span class="font-extrabold text-heading">{{ number_format($avgRating, 1, ',', '.') }} ★</span>
                            <span class="text-muted ml-1">({{ $totalReviewsCount }}+ ulasan)</span>
                        </div>
                        <div>
                            <span class="font-extrabold text-heading">Rp {{ (int) ($minDailyPrice / 1000) }}rb</span>
                            <span class="text-muted ml-1">/ 24 jam</span>
                        </div>
                        <div>
                            <span class="font-extrabold text-heading">1×24 Jam</span>
                            <span class="text-muted ml-1">Respon Keluhan</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div class="rounded-2xl overflow-hidden border border-soft shadow-lg aspect-[16/10] bg-forest-50 dark:bg-[#151E1A]">
                        <img src="{{ asset('images/hero/jogja-merapi.jpg') }}"
                             alt="Armada Rental Mobil Flobamora Yogyakarta"
                             class="w-full h-full object-cover">
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if($highlightPromo)
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-12" x-data="{ copied: false }">
        <div class="rounded-2xl bg-forest-900 dark:bg-[#133222] text-white px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-xs sm:text-sm font-semibold">
                Promo Pelanggan Baru: <span class="text-amber-300 font-bold">Diskon {{ $highlightPromo->discount_value }}%</span> + Gratis Antar Stasiun Tugu / Sleman.
            </p>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        @click="navigator.clipboard.writeText('{{ $highlightPromo->code }}'); copied = true; setTimeout(() => copied = false, 2000)"
                        class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 font-mono text-xs font-bold cursor-pointer transition">
                    <span x-show="!copied">{{ $highlightPromo->code }}</span>
                    <span x-show="copied" x-cloak>Tersalin ✓</span>
                </button>
                <a href="{{ route('booking.create', ['promo' => $highlightPromo->code]) }}"
                   class="px-3.5 py-1.5 rounded-lg bg-white text-forest-900 hover:bg-forest-50 text-xs font-bold transition">
                    Pakai
                </a>
            </div>
        </div>
    </section>
    @endif

    <section class="py-10 lg:py-14">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-heading">Unit Favorit di Yogyakarta</h2>
                    <p class="text-sm text-muted mt-1">Ketersediaan armada diperbarui otomatis secara real-time.</p>
                </div>
                <a href="{{ route('catalog') }}" class="text-xs sm:text-sm font-bold text-forest-800 dark:text-emerald-400 hover:underline shrink-0">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($featuredVehicles as $vehicle)
                    <article class="surface-card-hover overflow-hidden flex flex-col">
                        <div class="relative aspect-[16/10] bg-black/5 overflow-hidden">
                            <img src="{{ $vehicle->image_url }}" alt="{{ $vehicle->name }}"
                                 class="w-full h-full object-cover">
                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/95 dark:bg-[#0D1310]/90 text-heading">
                                {{ $vehicle->availability_badge_text }}
                            </span>
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-base font-extrabold text-heading">{{ $vehicle->name }}</h3>
                                    <span class="text-xs font-bold text-amber-500">★ {{ number_format($vehicle->rating_avg, 1) }}</span>
                                </div>
                                <p class="text-xs text-muted mt-1">
                                    {{ $vehicle->seats }} Kursi • {{ $vehicle->transmission }} • {{ $vehicle->fuel_type }}
                                </p>
                            </div>

                            <div class="pt-3 border-t border-soft flex items-center justify-between gap-2">
                                <div>
                                    <span class="block text-[11px] text-muted">{{ $vehicle->requires_driver ? 'Dengan Sopir' : 'Lepas Kunci' }}</span>
                                    <span class="text-base font-extrabold text-heading">
                                        Rp {{ number_format($vehicle->requires_driver ? $vehicle->with_driver_daily_price : $vehicle->daily_price, 0, ',', '.') }}<span class="text-xs font-normal text-muted">/hr</span>
                                    </span>
                                </div>
                                <a href="{{ route('booking.create', $vehicle) }}" class="btn-primary px-4 py-2 text-xs">
                                    Pesan
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="surface-card p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2 max-w-xl">
                    <span class="text-xs font-bold text-forest-800 dark:text-emerald-400">Garasi Resmi Sleman, DIY</span>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-heading">Garasi Pucanganom, Wedomartani</h2>
                    <p class="text-sm text-muted">
                        Pucanganom RT.08/RW.27, Wedomartani, Ngemplak, Sleman, DIY 55584 • Buka setiap hari 06.00–22.00 WIB.
                    </p>
                    <div class="flex flex-wrap gap-x-5 gap-y-1 pt-1 text-xs text-body font-medium">
                        <span>UGM / UII ±15 mnt</span>
                        <span>•</span>
                        <span>Stasiun Tugu ±25 mnt</span>
                        <span>•</span>
                        <span>Bandara YIA ±60 mnt</span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a href="https://maps.google.com/?q=-7.7289,110.4214" target="_blank" rel="noopener noreferrer"
                       class="btn-secondary px-4 py-2.5 text-xs sm:text-sm">
                        Buka Google Maps
                    </a>
                    <a href="{{ route('booking.create') }}" class="btn-primary px-4 py-2.5 text-xs sm:text-sm">
                        Booking Sekarang
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="py-10 lg:py-14">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-heading">Ulasan Pelanggan</h2>
                    <p class="text-sm text-muted mt-1">Rata-rata {{ number_format($avgRating, 1, ',', '.') }} / 5,0 dari penyewa terverifikasi di Jogja.</p>
                </div>
                <a href="{{ route('reviews.index') }}" class="text-xs sm:text-sm font-bold text-forest-800 dark:text-emerald-400 hover:underline shrink-0">
                    Semua Ulasan &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($reviews as $review)
                    <article class="surface-card p-6 flex flex-col justify-between gap-5">
                        <div class="space-y-3">
                            <div class="text-amber-500 text-sm">{{ str_repeat('★', $review->rating) }}</div>
                            <p class="text-sm text-body leading-relaxed">"{{ $review->comment }}"</p>
                        </div>
                        <div class="flex items-center gap-3 pt-4 border-t border-soft">
                            <div class="w-9 h-9 rounded-full bg-forest-900 dark:bg-forest-700 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                {{ $review->user?->initials ?? 'FL' }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-heading truncate">{{ $review->user?->name }}</p>
                                <p class="text-xs text-muted truncate">{{ $review->user?->member_level_label }} • {{ $review->vehicle?->name }}</p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection
