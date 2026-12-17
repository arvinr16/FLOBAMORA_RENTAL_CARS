@extends('layouts.admin')

@section('title', 'Ringkasan CRM — Flobamora Jogja')
@section('page_title', 'Ringkasan CRM')
@section('page_subtitle', 'Garasi Wedomartani, Sleman • ' . now()->translatedFormat('d F Y, H:i') . ' WIB')

@section('topbar_badge')
    <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-100 dark:bg-emerald-950 text-emerald-900 dark:text-emerald-300 text-xs font-bold">
        SLA {{ $slaCompliance }}%
    </span>
@endsection

@section('content')
    <div class="space-y-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="surface-card p-5 space-y-1.5">
                <span class="text-xs font-semibold text-muted">Total Pendapatan</span>
                <p class="text-2xl font-extrabold text-heading">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
                <p class="text-xs text-forest-700 dark:text-emerald-400">Cross-sell: Rp {{ number_format($crossSellRevenue, 0, ',', '.') }}</p>
            </div>

            <div class="surface-card p-5 space-y-1.5">
                <span class="text-xs font-semibold text-muted">Okupansi Armada</span>
                <p class="text-2xl font-extrabold text-heading">{{ number_format($occupancyRate, 1, ',', '.') }}%</p>
                <p class="text-xs text-muted">{{ $rentedUnits }} disewa • {{ $availableUnits }} ready</p>
            </div>

            <div class="surface-card p-5 space-y-1.5">
                <span class="text-xs font-semibold text-muted">Pelanggan Terdaftar</span>
                <p class="text-2xl font-extrabold text-heading">{{ $totalCustomers }} Akun</p>
                <p class="text-xs text-muted">Unit favorit: {{ $favoriteVehicle?->name ?? '-' }}</p>
            </div>

            <div class="surface-card p-5 space-y-1.5">
                <span class="text-xs font-semibold text-muted">Keluhan &amp; Rating</span>
                <p class="text-2xl font-extrabold text-heading">{{ number_format($avgRating, 1, ',', '.') }} ★</p>
                <p class="text-xs text-muted">{{ $openComplaints }} tiket aktif • {{ $resolvedComplaints }} selesai</p>
            </div>
        </div>

        @if($pendingBookingsCount > 0 || $inactiveCustomers->isNotEmpty() || $escalatedComplaints > 0)
            <div class="surface-card p-4 flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm">
                <div class="flex flex-wrap items-center gap-4 text-body">
                    @if($pendingBookingsCount > 0)
                        <span><strong>{{ $pendingBookingsCount }}</strong> booking menunggu verifikasi</span>
                    @endif
                    @if($inactiveCustomers->isNotEmpty())
                        <span><strong>{{ $inactiveCustomers->count() }}</strong> pelanggan siap kampanye Win-Back (&gt;90 hari)</span>
                    @endif
                    @if($escalatedComplaints > 0)
                        <span class="text-red-600 dark:text-red-400 font-bold">{{ $escalatedComplaints }} tiket eskalasi Owner</span>
                    @endif
                </div>
                <div class="flex items-center gap-3 text-xs font-bold">
                    <a href="{{ route('admin.bookings.index') }}" class="text-forest-800 dark:text-emerald-400 hover:underline">Booking &rarr;</a>
                    <a href="{{ route('admin.customers.index', ['filter' => 'inactive_90d']) }}" class="text-amber-600 dark:text-amber-400 hover:underline">Win-Back &rarr;</a>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 surface-card p-6 space-y-5">
                <div>
                    <h2 class="text-base font-extrabold text-heading">Segmentasi Pelanggan</h2>
                    <p class="text-xs text-muted mt-0.5">Distribusi pasar untuk strategi CRM terarah.</p>
                </div>

                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between text-xs font-bold mb-1.5">
                            <span class="text-body">Wisatawan</span>
                            <span class="text-heading">{{ $segmentPercentages['wisatawan'] }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-black/5 dark:bg-white/10 overflow-hidden">
                            <div class="h-full rounded-full bg-forest-800 dark:bg-emerald-500" style="width: {{ max(5, $segmentPercentages['wisatawan']) }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs font-bold mb-1.5">
                            <span class="text-body">Mahasiswa &amp; Lokal</span>
                            <span class="text-heading">{{ $segmentPercentages['mahasiswa'] }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-black/5 dark:bg-white/10 overflow-hidden">
                            <div class="h-full rounded-full bg-amber-600" style="width: {{ max(5, $segmentPercentages['mahasiswa']) }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs font-bold mb-1.5">
                            <span class="text-body">Instansi / Dinas</span>
                            <span class="text-heading">{{ $segmentPercentages['instansi'] }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-black/5 dark:bg-white/10 overflow-hidden">
                            <div class="h-full rounded-full bg-forest-600 dark:bg-teal-400" style="width: {{ max(5, $segmentPercentages['instansi']) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 surface-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-extrabold text-heading">Tiket Keluhan Terbaru</h2>
                        <p class="text-xs text-muted mt-0.5">Target respons 1×24 jam</p>
                    </div>
                    <a href="{{ route('admin.complaints.index') }}" class="text-xs font-bold text-forest-800 dark:text-emerald-400 hover:underline">Semua &rarr;</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm text-left">
                        <thead class="text-[11px] font-bold uppercase text-muted border-b border-soft">
                            <tr>
                                <th class="py-2 pr-3">Tiket</th>
                                <th class="py-2 pr-3">Pelanggan</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 text-right">Respons</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--border-soft)]">
                            @foreach($recentComplaints as $c)
                                <tr>
                                    <td class="py-3 pr-3 font-mono font-bold text-xs text-heading whitespace-nowrap">{{ $c->ticket_code }}</td>
                                    <td class="py-3 pr-3 text-body">{{ $c->user?->name }}</td>
                                    <td class="py-3 pr-3">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold whitespace-nowrap
                                            {{ $c->status === 'selesai' ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-900 dark:text-emerald-300' : ($c->status === 'eskalasi_owner' ? 'bg-red-100 dark:bg-red-950 text-red-800 dark:text-red-300' : 'bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-300') }}">
                                            {{ $c->status_label }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-right font-mono text-xs text-muted whitespace-nowrap">{{ $c->formatted_response_time }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
