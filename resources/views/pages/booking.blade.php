@extends('layouts.app')

@section('title', 'Pemesanan Online — Flobamora Jogja')

@section('content')
    @php
        $vehiclesJson = $vehicles->map(fn ($v) => [
            'id' => $v->id,
            'name' => $v->name,
            'slug' => $v->slug,
            'category' => $v->category,
            'transmission' => $v->transmission,
            'seats' => $v->seats,
            'daily_price' => $v->daily_price,
            'driver_daily_fee' => $v->driver_daily_fee,
            'weekly_price' => $v->weekly_price,
            'monthly_price' => $v->monthly_price,
            'tour_package_price' => $v->tour_package_price,
            'requires_driver' => $v->requires_driver,
            'available_units' => $v->available_units,
            'rating_avg' => number_format($v->rating_avg, 1, ',', '.'),
            'total_bookings' => $v->total_bookings,
            'image_url' => $v->image_url,
        ])->values();
    @endphp

    <section class="py-8 lg:py-12"
             x-data="bookingCart({
                vehicles: {{ Js::from($vehiclesJson) }},
                initialVehicleId: {{ old('vehicle_id', $selectedVehicle?->id ?? $vehicles->first()?->id ?? 1) }},
                initialService: '{{ old('service_type', $prefillService) }}',
                initialDuration: {{ old('duration_days', $prefillService === 'mingguan' ? 7 : ($prefillService === 'bulanan' ? 30 : 3)) }},
                initialWithDriver: {{ old('with_driver', $selectedVehicle?->requires_driver ? 'true' : 'false') ? 'true' : 'false' }},
                initialWithTour: {{ old('with_tour_package', $prefillTour ? 'true' : 'false') ? 'true' : 'false' }},
                initialPickup: '{{ old('pickup_location', $prefillPickup) }}',
                initialPromo: '{{ old('promo_code', $prefillPromo) }}',
                initialVoucherId: '{{ old('voucher_id', '') }}',
                calculateUrl: '{{ route('booking.calculate') }}',
                csrf: '{{ csrf_token() }}'
             })"
             x-init="recalculate()">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <a href="{{ route('catalog') }}" class="btn-secondary px-3 py-1.5 text-xs">&larr; Katalog</a>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-heading">Pemesanan Online</h1>
                </div>
                <span class="text-xs font-semibold text-muted">Garasi Wedomartani, Sleman</span>
            </div>

            <form method="POST" action="{{ route('booking.store') }}" enctype="multipart/form-data"
                  class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                @csrf

                <div class="lg:col-span-7 space-y-6">
                    <div class="surface-card p-4 flex items-center gap-4">
                        <img :src="selectedVehicle.image_url" :alt="selectedVehicle.name"
                             class="w-24 sm:w-32 h-20 object-cover rounded-xl shrink-0">
                        <div class="min-w-0 flex-1">
                            <span class="text-[11px] font-bold"
                                  :class="selectedVehicle.available_units > 0 ? 'text-forest-800 dark:text-emerald-400' : 'text-red-600'"
                                  x-text="selectedVehicle.available_units > 0 ? ('Ready ' + selectedVehicle.available_units + ' unit') : 'Sedang disewa semua'"></span>
                            <h2 class="text-base sm:text-lg font-extrabold text-heading truncate" x-text="selectedVehicle.name"></h2>
                            <p class="text-xs text-muted" x-text="selectedVehicle.seats + ' Kursi • ' + selectedVehicle.transmission + ' • ★ ' + selectedVehicle.rating_avg"></p>
                        </div>
                        <div class="text-right shrink-0 hidden sm:block">
                            <span class="block text-[11px] text-muted">Tarif / 24 jam</span>
                            <span class="text-base font-extrabold text-heading" x-text="formatRp(selectedVehicle.daily_price)"></span>
                        </div>
                    </div>

                    <div class="surface-card p-5 sm:p-6 space-y-6">
                        <div class="space-y-4">
                            <h3 class="text-sm font-extrabold uppercase tracking-wider text-muted">1. Jadwal &amp; Lokasi</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-body mb-1.5">Unit Armada</label>
                                    <select name="vehicle_id" x-model.number="vehicleId" @change="onVehicleChange()" class="input-clean px-3 py-2.5 text-sm">
                                        @foreach($vehicles as $v)
                                            <option value="{{ $v->id }}">{{ $v->name }} (Rp {{ number_format($v->daily_price, 0, ',', '.') }}/hr)</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-body mb-1.5">Skema Sewa</label>
                                    <select name="service_type" x-model="serviceType" @change="onServiceChange()" class="input-clean px-3 py-2.5 text-sm">
                                        <option value="harian">Harian (24 Jam)</option>
                                        <option value="mingguan">Mingguan (Hemat 12%)</option>
                                        <option value="bulanan">Bulanan (30 Hari)</option>
                                        <option value="tahunan">Kontrak Tahunan</option>
                                        <option value="tour">Paket Tour Jogja</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-body mb-1.5">Titik Ambil / Antar</label>
                                    <select name="pickup_location" x-model="pickupLocation" @change="recalculate()" class="input-clean px-3 py-2.5 text-sm">
                                        <option value="Garasi Wedomartani, Ngemplak, Sleman">Garasi Wedomartani (Gratis)</option>
                                        <option value="Stasiun Tugu Yogyakarta">Stasiun Tugu (Gratis)</option>
                                        <option value="Stasiun Lempuyangan Yogyakarta">Stasiun Lempuyangan (Gratis)</option>
                                        <option value="Kampus UGM / UII / Area Jakal">Kampus UGM / UII / Jakal (Gratis)</option>
                                        <option value="Hotel Area Malioboro / Kota Jogja">Hotel Area Jogja (Gratis)</option>
                                        <option value="Bandara YIA Kulon Progo">Bandara YIA (+100rb / Free Gold)</option>
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-body mb-1.5">Mulai</label>
                                        <input type="date" name="start_date" value="{{ old('start_date', now()->addDay()->format('Y-m-d')) }}"
                                               min="{{ now()->format('Y-m-d') }}" required class="input-clean px-3 py-2.5 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-body mb-1.5">Durasi (Hr)</label>
                                        <input type="number" name="duration_days" x-model.number="durationDays" @input="recalculate()" min="1" max="365" required
                                               class="input-clean px-3 py-2.5 text-sm font-bold">
                                    </div>
                                </div>
                            </div>

                            <div x-show="serviceType === 'harian' && durationDays >= 5 && durationDays <= 7" x-cloak
                                 class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 px-4 py-3 flex items-center justify-between gap-3 text-xs">
                                <span class="text-amber-900 dark:text-amber-200">Hemat 12% dengan beralih ke <strong>Paket Mingguan</strong>!</span>
                                <button type="button" @click="serviceType = 'mingguan'; durationDays = 7; recalculate()"
                                        class="px-3 py-1.5 rounded-lg bg-amber-700 text-white font-bold shrink-0 cursor-pointer">Upgrade</button>
                            </div>
                        </div>

                        <div class="pt-5 border-t border-soft space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-extrabold uppercase tracking-wider text-muted">2. Dokumen Verifikasi</h3>
                                @auth
                                    @if(auth()->user()->identity_status === 'verified')
                                        <span class="text-xs font-bold text-forest-800 dark:text-emerald-400">Terverifikasi ✓</span>
                                    @endif
                                @endauth
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="surface-subtle rounded-xl p-3.5 flex items-center justify-between gap-2 cursor-pointer hover:border-forest-700 transition">
                                    <div class="min-w-0">
                                        <span class="block text-xs font-bold text-heading">Foto e-KTP</span>
                                        <span class="block text-[11px] text-muted truncate" x-text="ktpFileName || '{{ auth()->check() && auth()->user()->identity_status === 'verified' ? 'Sudah tersimpan' : 'JPG/PNG/PDF maks. 5MB' }}'"></span>
                                    </div>
                                    <span class="btn-secondary px-2.5 py-1 text-[11px] shrink-0">Pilih</span>
                                    <input type="file" name="ktp_file" accept=".jpg,.jpeg,.png,.pdf" class="sr-only" @change="ktpFileName = $event.target.files[0]?.name || ''">
                                </label>

                                <label class="surface-subtle rounded-xl p-3.5 flex items-center justify-between gap-2 cursor-pointer hover:border-forest-700 transition">
                                    <div class="min-w-0">
                                        <span class="block text-xs font-bold text-heading">Foto SIM A</span>
                                        <span class="block text-[11px] text-muted truncate" x-text="simFileName || '{{ auth()->check() && auth()->user()->identity_status === 'verified' ? 'Sudah tersimpan' : 'JPG/PNG/PDF maks. 5MB' }}'"></span>
                                    </div>
                                    <span class="btn-secondary px-2.5 py-1 text-[11px] shrink-0">Pilih</span>
                                    <input type="file" name="sim_file" accept=".jpg,.jpeg,.png,.pdf" class="sr-only" @change="simFileName = $event.target.files[0]?.name || ''">
                                </label>
                            </div>
                        </div>

                        <div class="pt-5 border-t border-soft space-y-3">
                            <h3 class="text-sm font-extrabold uppercase tracking-wider text-muted">3. Pembayaran &amp; Catatan</h3>
                            <div class="grid grid-cols-2 gap-2.5">
                                @php
                                    $methods = [
                                        ['val' => 'qris', 'label' => 'QRIS Instan'],
                                        ['val' => 'transfer_bank', 'label' => 'Transfer Bank'],
                                        ['val' => 'virtual_account', 'label' => 'Virtual Account'],
                                    ];
                                    if (auth()->check() && auth()->user()->segment === 'instansi') {
                                        $methods[] = ['val' => 'invoice_instansi', 'label' => 'Invoice Instansi'];
                                    }
                                @endphp
                                @foreach($methods as $idx => $m)
                                    <label class="surface-subtle rounded-xl px-3.5 py-2.5 flex items-center gap-2.5 text-xs sm:text-sm font-semibold text-heading cursor-pointer has-[:checked]:border-forest-800 dark:has-[:checked]:border-emerald-400">
                                        <input type="radio" name="payment_method" value="{{ $m['val'] }}" class="accent-forest-900" @checked($idx === 0)>
                                        <span>{{ $m['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Catatan penjemputan (opsional, misal jam tiba di Stasiun Tugu)"
                                   class="input-clean px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 space-y-5 lg:sticky lg:top-24">
                    <div class="surface-card p-5 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-heading">Rekomendasi Tambahan</h3>
                            <span class="text-[11px] font-bold text-amber-600 dark:text-amber-400">Opsional</span>
                        </div>

                        <label class="surface-subtle rounded-xl p-3.5 flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="with_driver" value="1" x-model="withDriver" :disabled="selectedVehicle.requires_driver" @change="recalculate()"
                                   class="mt-0.5 w-4 h-4 accent-forest-900">
                            <div class="flex-1 text-xs">
                                <div class="flex justify-between font-bold text-heading">
                                    <span>Sopir Lokal Jogja</span>
                                    <span x-text="'+' + formatRp(selectedVehicle.driver_daily_fee) + '/hr'"></span>
                                </div>
                                <p class="text-muted mt-0.5">Hafal rute Merapi, Borobudur, &amp; Gunungkidul.</p>
                            </div>
                        </label>

                        <label class="surface-subtle rounded-xl p-3.5 flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="with_tour_package" value="1" x-model="withTour" @change="recalculate()"
                                   class="mt-0.5 w-4 h-4 accent-forest-900">
                            <div class="flex-1 text-xs">
                                <div class="flex justify-between font-bold text-heading">
                                    <span>Paket Tour Jogja (-15%)</span>
                                    <span class="text-amber-600 dark:text-amber-400" x-text="'+' + formatRp(Math.round(selectedVehicle.tour_package_price * 0.85))"></span>
                                </div>
                                <p class="text-muted mt-0.5">Rute Prambanan, Tebing Breksi &amp; Lava Tour Merapi.</p>
                            </div>
                        </label>
                    </div>

                    <div class="surface-card p-5 space-y-4" x-data="{ showPromo: {{ $prefillPromo ? 'true' : 'false' }} }">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-extrabold text-heading">Ringkasan Biaya</h3>
                            <button type="button" @click="showPromo = !showPromo"
                                    class="text-xs font-bold text-forest-800 dark:text-emerald-400 hover:underline cursor-pointer">
                                <span x-text="showPromo ? 'Tutup Promo' : '+ Promo / Voucher'"></span>
                            </button>
                        </div>

                        <div x-show="showPromo" x-cloak class="space-y-2.5 pb-3 border-b border-soft">
                            <div class="flex gap-2">
                                <input type="text" name="promo_code" x-model="promoCode" placeholder="Kode promo (FLOBAMORAJOGJA)"
                                       class="input-clean px-3 py-2 text-xs font-mono uppercase">
                                <button type="button" @click="recalculate()" class="btn-secondary px-3.5 py-2 text-xs cursor-pointer">Pakai</button>
                            </div>
                            <p x-show="calc.promo_message" x-cloak class="text-xs font-semibold text-forest-700 dark:text-emerald-400" x-text="calc.promo_message"></p>
                            <p x-show="calc.promo_error" x-cloak class="text-xs font-semibold text-red-600 dark:text-red-400" x-text="calc.promo_error"></p>

                            @if($usableVouchers->isNotEmpty())
                                <select name="voucher_id" x-model="voucherId" @change="recalculate()" class="input-clean px-3 py-2 text-xs">
                                    <option value="">-- Pilih Voucher Loyalitas --</option>
                                    @foreach($usableVouchers as $v)
                                        <option value="{{ $v->id }}">{{ $v->code }} — {{ $v->title }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted" x-text="selectedVehicle.name + ' (' + durationDays + ' hr)'"></span>
                                <span class="font-semibold text-heading" x-text="formatRp(calc.base_price)"></span>
                            </div>
                            <div x-show="calc.driver_fee > 0" x-cloak class="flex justify-between">
                                <span class="text-muted">Sopir Lokal Jogja</span>
                                <span class="font-semibold text-heading" x-text="formatRp(calc.driver_fee)"></span>
                            </div>
                            <div x-show="calc.tour_fee > 0" x-cloak class="flex justify-between">
                                <span class="text-muted">Paket Tour Jogja</span>
                                <span class="font-semibold text-heading" x-text="formatRp(calc.tour_fee)"></span>
                            </div>
                            <div x-show="calc.delivery_fee > 0" x-cloak class="flex justify-between">
                                <span class="text-muted">Antar Bandara YIA</span>
                                <span class="font-semibold text-heading" x-text="formatRp(calc.delivery_fee)"></span>
                            </div>
                            <div x-show="calc.member_discount_amount > 0" x-cloak class="flex justify-between text-forest-700 dark:text-emerald-400 font-semibold">
                                <span x-text="'Diskon Member (' + calc.member_discount_percent + '%)'"></span>
                                <span x-text="'-' + formatRp(calc.member_discount_amount)"></span>
                            </div>
                            <div x-show="calc.promo_discount_amount > 0" x-cloak class="flex justify-between text-forest-700 dark:text-emerald-400 font-semibold">
                                <span>Diskon Promo</span>
                                <span x-text="'-' + formatRp(calc.promo_discount_amount)"></span>
                            </div>
                            <div x-show="calc.voucher_discount_amount > 0" x-cloak class="flex justify-between text-forest-700 dark:text-emerald-400 font-semibold">
                                <span>Voucher Loyalitas</span>
                                <span x-text="'-' + formatRp(calc.voucher_discount_amount)"></span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-soft flex items-baseline justify-between">
                            <span class="text-sm font-bold text-heading">Total</span>
                            <span class="text-2xl font-extrabold text-heading" x-text="formatRp(calc.total_price)"></span>
                        </div>

                        <p class="text-xs text-muted text-center">
                            Estimasi hadiah: <strong class="text-amber-600 dark:text-amber-400" x-text="'+' + calc.estimated_points + ' Poin Loyalitas'"></strong>
                        </p>

                        @auth
                            <button type="submit" :disabled="selectedVehicle.available_units <= 0"
                                    class="btn-primary w-full py-3 text-sm cursor-pointer disabled:opacity-50">
                                Konfirmasi &amp; Bayar Booking
                            </button>
                        @else
                            <a href="{{ route('auth.index', ['tab' => 'login']) }}" class="btn-primary w-full py-3 text-sm">
                                Masuk untuk Lanjut Booking
                            </a>
                        @endauth
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
<script>
function bookingCart(config) {
    return {
        vehicles: config.vehicles,
        vehicleId: config.initialVehicleId,
        serviceType: config.initialService,
        durationDays: config.initialDuration,
        withDriver: config.initialWithDriver,
        withTour: config.initialWithTour,
        pickupLocation: config.initialPickup,
        promoCode: config.initialPromo,
        voucherId: config.initialVoucherId,
        ktpFileName: '',
        simFileName: '',
        calc: {
            base_price: 0, driver_fee: 0, tour_fee: 0, delivery_fee: 0,
            member_discount_percent: 0, member_discount_amount: 0,
            promo_discount_amount: 0, promo_message: '', promo_error: '',
            voucher_discount_amount: 0, total_price: 0, estimated_points: 0,
        },
        get selectedVehicle() {
            return this.vehicles.find(v => v.id === Number(this.vehicleId)) || this.vehicles[0];
        },
        onVehicleChange() {
            if (this.selectedVehicle.requires_driver) this.withDriver = true;
            this.recalculate();
        },
        onServiceChange() {
            if (this.serviceType === 'mingguan' && this.durationDays < 7) this.durationDays = 7;
            if (this.serviceType === 'bulanan' && this.durationDays < 30) this.durationDays = 30;
            if (this.serviceType === 'tour') this.withTour = true;
            this.recalculate();
        },
        async recalculate() {
            try {
                const res = await fetch(config.calculateUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify({
                        vehicle_id: this.vehicleId,
                        service_type: this.serviceType,
                        duration_days: Math.max(1, Number(this.durationDays) || 1),
                        with_driver: this.withDriver || this.selectedVehicle.requires_driver,
                        with_tour_package: this.withTour,
                        pickup_location: this.pickupLocation,
                        promo_code: this.promoCode,
                        voucher_id: this.voucherId ? Number(this.voucherId) : null
                    })
                });
                if (res.ok) this.calc = await res.json();
            } catch (e) {}
        },
        formatRp(amount) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(amount || 0));
        }
    };
}
</script>
@endpush
