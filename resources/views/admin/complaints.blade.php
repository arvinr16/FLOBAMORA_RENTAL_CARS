@extends('layouts.admin')

@section('title', 'Tiket Keluhan — CRM Flobamora')
@section('page_title', 'Tiket Keluhan (SLA 1×24 Jam)')
@section('page_subtitle', 'Tindak lanjuti keluhan pelanggan, beri kompensasi poin, dan proses eskalasi Owner.')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap gap-2">
            @foreach(['semua' => 'Semua', 'baru' => 'Baru', 'diproses' => 'Diproses', 'menunggu_konfirmasi' => 'Konfirmasi', 'eskalasi_owner' => 'Eskalasi Owner', 'selesai' => 'Selesai'] as $k => $lbl)
                <a href="{{ route('admin.complaints.index', ['status' => $k]) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold border
                   {{ $status === $k ? 'bg-forest-900 dark:bg-forest-700 text-white border-transparent' : 'border-soft text-muted' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        <div class="space-y-4">
            @forelse($complaints as $c)
                <article class="surface-card p-5 space-y-4 {{ $c->status === 'eskalasi_owner' ? 'border-red-400 dark:border-red-700' : '' }}">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 pb-3 border-b border-soft">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-heading">{{ $c->ticket_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold
                                    {{ $c->status === 'selesai' ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-900 dark:text-emerald-300' : ($c->status === 'eskalasi_owner' ? 'bg-red-100 dark:bg-red-950 text-red-800 dark:text-red-300' : 'bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-300') }}">
                                    {{ $c->status_label }}
                                </span>
                                <span class="text-xs text-muted">{{ $c->user?->name }}</span>
                            </div>
                            <h3 class="text-base font-extrabold text-heading mt-1">{{ $c->subject }}</h3>
                        </div>
                        <span class="text-xs font-semibold text-muted shrink-0">SLA: {{ $c->formatted_response_time }}</span>
                    </div>

                    <p class="text-sm text-body">{{ $c->description }}</p>

                    @if($c->escalation_reason)
                        <div class="rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 p-3.5 text-xs text-red-900 dark:text-red-200">
                            <strong>Alasan Eskalasi:</strong> {{ $c->escalation_reason }}
                        </div>
                    @endif

                    @if($c->owner_decision)
                        <div class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 p-3.5 text-xs text-amber-900 dark:text-amber-200">
                            <strong>Keputusan Owner ({{ $c->ownerDecider?->name ?? 'Rustam' }}):</strong> {{ $c->owner_decision }}
                        </div>
                    @endif

                    @if($c->status !== 'selesai' && $c->status !== 'eskalasi_owner')
                        <form method="POST" action="{{ route('admin.complaints.respond', $c) }}" class="space-y-3 pt-2">
                            @csrf
                            <textarea name="admin_response" rows="2" required placeholder="Tindak lanjut & solusi Admin..." class="input-clean px-3 py-2 text-xs sm:text-sm">{{ $c->admin_response }}</textarea>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <select name="status" class="input-clean px-3 py-2 text-xs">
                                    <option value="diproses" @selected($c->status === 'diproses')>Diproses</option>
                                    <option value="menunggu_konfirmasi" @selected(in_array($c->status, ['baru', 'menunggu_konfirmasi']))>Menunggu Konfirmasi</option>
                                    <option value="selesai">Tutup Selesai</option>
                                </select>
                                <input type="number" name="compensation_points" min="0" max="500" value="0" placeholder="Kompensasi Poin" class="input-clean px-3 py-2 text-xs">
                                <button type="submit" class="btn-primary py-2 text-xs cursor-pointer">Kirim Tindak Lanjut</button>
                            </div>
                        </form>
                    @endif

                    @if($c->status === 'eskalasi_owner')
                        @if(auth()->user()->isOwner())
                            <form method="POST" action="{{ route('admin.complaints.owner-decision', $c) }}"
                                  class="rounded-xl bg-amber-50/70 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 p-4 space-y-3">
                                @csrf
                                <h4 class="text-xs font-extrabold uppercase text-amber-900 dark:text-amber-200">Keputusan Akhir Owner (Rustam)</h4>
                                <textarea name="owner_decision" rows="2" required placeholder="Tetapkan keputusan akhir..." class="input-clean px-3 py-2 text-xs sm:text-sm"></textarea>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <input type="number" name="compensation_points" min="0" max="1000" value="100" class="input-clean w-28 px-3 py-1.5 text-xs font-bold">
                                    <button type="submit" class="btn-primary px-4 py-2 text-xs cursor-pointer">Tetapkan &amp; Tutup Tiket</button>
                                </div>
                            </form>
                        @else
                            <p class="text-xs font-semibold text-red-600 dark:text-red-400">Menunggu keputusan akhir dari Owner (Rustam).</p>
                        @endif
                    @endif
                </article>
            @empty
                <div class="surface-card p-10 text-center text-sm text-muted">Tidak ada tiket keluhan.</div>
            @endforelse
        </div>

        {{ $complaints->links() }}
    </div>
@endsection
