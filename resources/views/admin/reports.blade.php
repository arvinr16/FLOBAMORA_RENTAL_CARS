@extends('layouts.admin')

@section('title', 'Laporan CRM — Flobamora Jogja')
@section('page_title', 'Laporan Strategis e-CRM')
@section('page_subtitle', 'Analisis pendapatan per segmen, armada favorit, dan export data CSV.')

@section('topbar_badge')
    <a href="{{ route('admin.reports', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn-primary px-3 py-2 text-xs">
        Export CSV
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="surface-card p-5">
                <span class="text-xs text-muted">Segmen Wisatawan</span>
                <p class="text-xl font-extrabold text-heading mt-1">Rp {{ number_format($revenueBySegment['wisatawan'], 0, ',', '.') }}</p>
            </div>
            <div class="surface-card p-5">
                <span class="text-xs text-muted">Segmen Instansi</span>
                <p class="text-xl font-extrabold text-heading mt-1">Rp {{ number_format($revenueBySegment['instansi'], 0, ',', '.') }}</p>
            </div>
            <div class="surface-card p-5">
                <span class="text-xs text-muted">Mahasiswa &amp; Lokal</span>
                <p class="text-xl font-extrabold text-heading mt-1">Rp {{ number_format($revenueBySegment['mahasiswa'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="surface-card overflow-hidden">
            <div class="p-5 border-b border-soft flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-extrabold text-heading">Rekap Transaksi Terpusat</h2>
                <div class="flex flex-wrap gap-1.5 no-print">
                    @foreach(['semua' => 'Semua', 'wisatawan' => 'Wisatawan', 'instansi' => 'Instansi', 'mahasiswa' => 'Mahasiswa'] as $k => $lbl)
                        <a href="{{ route('admin.reports', ['segmen' => $k]) }}"
                           class="px-3 py-1 rounded-lg text-xs font-bold {{ $segment === $k ? 'bg-forest-900 dark:bg-forest-700 text-white' : 'surface-subtle text-muted' }}">
                            {{ $lbl }}
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="text-[11px] font-bold uppercase text-muted border-b border-soft">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Pelanggan</th>
                            <th class="px-5 py-3">Unit</th>
                            <th class="px-5 py-3">Cross-Sell</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--border-soft)]">
                        @foreach($bookings as $b)
                            <tr>
                                <td class="px-5 py-3 font-mono font-bold text-heading">{{ $b->booking_code }}</td>
                                <td class="px-5 py-3 text-body">{{ $b->user?->name }}</td>
                                <td class="px-5 py-3 text-muted">{{ $b->vehicle?->name }}</td>
                                <td class="px-5 py-3 text-forest-700 dark:text-emerald-400 font-semibold">Rp {{ number_format($b->cross_sell_revenue, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 font-bold text-heading">Rp {{ number_format($b->total_price, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-muted">{{ $b->status_label }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
