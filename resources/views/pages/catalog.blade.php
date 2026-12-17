@extends('layouts.app')

@section('title', 'Katalog Armada — Rental Mobil Flobamora Jogja')

@section('content')
    <section class="py-10 lg:py-14">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-heading">Katalog Armada &amp; Layanan</h1>
                    <p class="text-sm text-muted mt-1">Pilih unit sesuai kebutuhan wisata, dinas instansi, atau mahasiswa di Jogja.</p>
                </div>
                <span class="text-xs font-semibold text-muted">Tarif transparan per 24 jam • Ketersediaan real-time</span>
            </div>

            <form method="GET" action="{{ route('catalog') }}" class="surface-card p-4 space-y-4">
                <div class="flex flex-wrap gap-2">
                    @foreach(['semua' => 'Semua Segmen', 'wisatawan' => 'Wisatawan', 'instansi' => 'Instansi / Dinas', 'mahasiswa' => 'Mahasiswa'] as $key => $label)
                        <a href="{{ route('catalog', array_merge(request()->query(), ['segmen' => $key])) }}"
                           class="px-3.5 py-1.5 rounded-lg text-xs font-bold border transition
                           {{ $segment === $key ? 'bg-forest-900 dark:bg-forest-700 text-white border-transparent' : 'border-soft text-muted hover:text-heading' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                    <input type="hidden" name="segmen" value="{{ $segment }}">
                    <div class="sm:col-span-5">
                        <input type="text" name="q" value="{{ $search }}" placeholder="Cari mobil (Brio, Avanza, Innova, HiAce)..."
                               class="input-clean px-3.5 py-2.5 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <select name="layanan" onchange="this.form.submit()" class="input-clean px-3 py-2.5 text-sm">
                            <option value="semua" @selected($service === 'semua')>Semua Layanan</option>
                            <option value="lepas_kunci" @selected($service === 'lepas_kunci')>Lepas Kunci</option>
                            <option value="dengan_sopir" @selected($service === 'dengan_sopir')>Dengan Sopir</option>
                            <option value="mingguan" @selected($service === 'mingguan')>Paket Mingguan</option>
                            <option value="tour" @selected($service === 'tour')>Paket Tour Jogja</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <select name="urut" onchange="this.form.submit()" class="input-clean px-3 py-2.5 text-sm">
                            <option value="populer" @selected($sort === 'populer')>Terpopuler</option>
                            <option value="termurah" @selected($sort === 'termurah')>Termurah</option>
                            <option value="termahal" @selected($sort === 'termahal')>Termahal</option>
                            <option value="rating" @selected($sort === 'rating')>Rating</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="btn-primary w-full py-2.5 text-sm cursor-pointer">Cari</button>
                    </div>
                </div>
            </form>

            @if($vehicles->isEmpty())
                <div class="surface-card p-12 text-center space-y-3">
                    <p class="font-bold text-heading">Tidak ada unit yang sesuai filter Anda.</p>
                    <a href="{{ route('catalog') }}" class="btn-secondary px-4 py-2 text-xs">Reset Filter</a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($vehicles as $vehicle)
                        <article class="surface-card-hover overflow-hidden flex flex-col">
                            <div class="relative aspect-[16/10] bg-black/5 overflow-hidden">
                                <img src="{{ $vehicle->image_url }}" alt="{{ $vehicle->name }}" class="w-full h-full object-cover">
                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/95 dark:bg-[#0D1310]/90 text-heading">
                                    {{ $vehicle->availability_badge_text }}
                                </span>
                            </div>

                            <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <span class="text-[11px] font-bold text-forest-800 dark:text-emerald-400">
                                                {{ $vehicle->badge_label ?: ucfirst($vehicle->segment_tag) }}
                                            </span>
                                            <h2 class="text-lg font-extrabold text-heading">{{ $vehicle->name }}</h2>
                                        </div>
                                        <span class="text-xs font-bold text-amber-500 shrink-0 mt-1">★ {{ number_format($vehicle->rating_avg, 1) }}</span>
                                    </div>

                                    <p class="text-xs text-muted">
                                        {{ $vehicle->seats }} Kursi • {{ $vehicle->transmission }} • {{ $vehicle->fuel_type }}
                                    </p>

                                    <p class="text-xs text-body line-clamp-2 leading-relaxed">
                                        {{ $vehicle->delivery_note }}
                                    </p>
                                </div>

                                <div class="pt-4 border-t border-soft space-y-3">
                                    <div class="flex items-baseline justify-between">
                                        <div>
                                            <span class="block text-[11px] text-muted">{{ $vehicle->requires_driver ? 'Harian + Sopir' : 'Lepas Kunci' }}</span>
                                            <span class="text-lg font-extrabold text-heading">
                                                Rp {{ number_format($vehicle->requires_driver ? $vehicle->with_driver_daily_price : $vehicle->daily_price, 0, ',', '.') }}<span class="text-xs font-normal text-muted">/hr</span>
                                            </span>
                                        </div>
                                        <div class="text-right">
                                            <span class="block text-[11px] text-muted">Mingguan</span>
                                            <span class="text-xs font-bold text-amber-600 dark:text-amber-400">
                                                Rp {{ number_format($vehicle->weekly_price, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>

                                    @if($vehicle->available_units > 0)
                                        <a href="{{ route('booking.create', ['vehicle' => $vehicle->slug, 'layanan' => in_array($service, ['harian', 'mingguan', 'tour']) ? $service : 'harian', 'lokasi' => $pickup ?: 'Garasi Wedomartani, Ngemplak, Sleman']) }}"
                                           class="btn-primary w-full py-2.5 text-xs sm:text-sm">
                                            Pilih &amp; Booking
                                        </a>
                                    @else
                                        <span class="block w-full py-2.5 rounded-lg bg-red-50 dark:bg-red-950/60 text-red-700 dark:text-red-300 text-xs font-bold text-center">
                                            Unit Sedang Disewa Semua
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
