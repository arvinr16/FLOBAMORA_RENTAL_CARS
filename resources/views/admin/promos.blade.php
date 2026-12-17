@extends('layouts.admin')

@section('title', 'Promo & Verifikasi Poin — CRM Flobamora')
@section('page_title', 'Promo Segmen & Penukaran Poin')
@section('page_subtitle', 'Kelola kode promo berbasis segmen dan verifikasi jadwal sopir penukaran 400 poin.')

@section('content')
    <div class="space-y-6" x-data="{ showAdd: false }">
        @if($pendingVouchers->isNotEmpty())
            <div class="surface-card p-5 space-y-3 border-amber-300 dark:border-amber-800">
                <h2 class="text-sm font-extrabold text-heading">Verifikasi Penukaran Sopir Gratis ({{ $pendingVouchers->count() }})</h2>
                @foreach($pendingVouchers as $pv)
                    <div class="surface-subtle rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="font-mono text-xs font-bold text-heading">{{ $pv->code }}</span>
                            <p class="text-xs text-body">{{ $pv->user?->name }} — {{ $pv->title }}</p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('admin.vouchers.verify', $pv) }}">
                                @csrf
                                <input type="hidden" name="decision" value="approve">
                                <button type="submit" class="btn-primary px-3 py-1.5 text-xs cursor-pointer">Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('admin.vouchers.verify', $pv) }}">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <button type="submit" class="btn-secondary px-3 py-1.5 text-xs text-red-600 cursor-pointer">Tolak</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="flex items-center justify-between">
            <h2 class="text-base font-extrabold text-heading">Daftar Kode Promo</h2>
            <button type="button" @click="showAdd = !showAdd" class="btn-primary px-4 py-2 text-xs cursor-pointer">
                <span x-text="showAdd ? 'Tutup Form' : '+ Promo Baru'"></span>
            </button>
        </div>

        <div x-show="showAdd" x-cloak class="surface-card p-5">
            <form method="POST" action="{{ route('admin.promos.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @csrf
                <input type="text" name="code" required placeholder="KODEPROMO" class="input-clean px-3 py-2 text-xs font-mono uppercase">
                <input type="text" name="title" required placeholder="Judul Promo" class="input-clean px-3 py-2 text-xs sm:col-span-2">
                <select name="target_segment" class="input-clean px-3 py-2 text-xs">
                    <option value="all">Semua Segmen</option>
                    <option value="wisatawan">Wisatawan</option>
                    <option value="instansi">Instansi</option>
                    <option value="mahasiswa">Mahasiswa</option>
                    <option value="new_customer">Pelanggan Baru</option>
                    <option value="inactive_90d">Win-Back (&gt;90 Hr)</option>
                </select>
                <select name="discount_type" class="input-clean px-3 py-2 text-xs">
                    <option value="percentage">Persentase (%)</option>
                    <option value="fixed">Nominal (Rp)</option>
                </select>
                <input type="number" name="discount_value" required value="15" placeholder="Nilai" class="input-clean px-3 py-2 text-xs">
                <input type="number" name="max_discount" value="250000" placeholder="Maks. Diskon" class="input-clean px-3 py-2 text-xs">
                <input type="date" name="valid_until" value="{{ now()->addMonths(3)->format('Y-m-d') }}" class="input-clean px-3 py-2 text-xs">
                <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                    <button type="submit" class="btn-primary px-5 py-2 text-xs cursor-pointer">Terbitkan</button>
                </div>
            </form>
        </div>

        <div class="surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="text-[11px] font-bold uppercase text-muted border-b border-soft">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Segmen</th>
                            <th class="px-5 py-3">Diskon</th>
                            <th class="px-5 py-3">Pakai</th>
                            <th class="px-5 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--border-soft)]">
                        @foreach($promos as $p)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <span class="font-mono font-bold text-heading">{{ $p->code }}</span>
                                    <span class="block text-xs text-muted">{{ $p->title }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-body">{{ $p->target_segment_label }}</td>
                                <td class="px-5 py-3.5 font-bold text-heading">{{ $p->discount_type === 'percentage' ? $p->discount_value . '%' : 'Rp ' . number_format($p->discount_value, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 font-mono text-muted">{{ $p->used_count }}x</td>
                                <td class="px-5 py-3.5 text-right">
                                    <form method="POST" action="{{ route('admin.promos.toggle', $p) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-bold {{ $p->is_active ? 'text-forest-700 dark:text-emerald-400' : 'text-muted' }} hover:underline cursor-pointer">
                                            {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
