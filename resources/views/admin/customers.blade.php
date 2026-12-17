@extends('layouts.admin')

@section('title', 'Pelanggan & Segmentasi — CRM Flobamora')
@section('page_title', 'Pelanggan & Segmentasi')
@section('page_subtitle', 'Basis data pelanggan terpusat, verifikasi identitas, poin loyalitas, dan kampanye Win-Back.')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap gap-2">
            @foreach(['semua' => 'Semua', 'wisatawan' => 'Wisatawan', 'instansi' => 'Instansi', 'mahasiswa' => 'Mahasiswa'] as $k => $lbl)
                <a href="{{ route('admin.customers.index', array_merge(request()->query(), ['segmen' => $k])) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold border {{ $segment === $k ? 'bg-forest-900 dark:bg-forest-700 text-white border-transparent' : 'border-soft text-muted' }}">
                    {{ $lbl }}
                </a>
            @endforeach
            <a href="{{ route('admin.customers.index', ['filter' => 'inactive_90d']) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold border {{ $filter === 'inactive_90d' ? 'bg-amber-600 text-white border-transparent' : 'border-amber-300 dark:border-amber-800 text-amber-700 dark:text-amber-300' }}">
                Win-Back (&gt;90 Hari)
            </a>
        </div>

        <div class="space-y-4">
            @forelse($customers as $c)
                <div class="surface-card p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-extrabold text-heading">{{ $c->name }}</h3>
                                <span class="text-xs font-bold text-forest-800 dark:text-emerald-400">{{ $c->segment_label }}</span>
                                <span class="text-xs text-muted">• {{ $c->member_level_label }} ({{ number_format($c->loyalty_points, 0, ',', '.') }} Pt)</span>
                            </div>
                            <p class="text-xs text-muted mt-0.5">
                                {{ $c->email }} • {{ $c->bookings_count }} sewa • Total Rp {{ number_format($c->total_spent ?? 0, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($c->ktp_path)
                                <a href="{{ route('documents.user', [$c, 'ktp']) }}" target="_blank" class="btn-secondary px-3 py-1.5 text-xs">KTP</a>
                            @endif
                            <form method="POST" action="{{ route('admin.customers.winback', $c) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold cursor-pointer">
                                    Kirim Win-Back
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 pt-3 border-t border-soft">
                        <form method="POST" action="{{ route('admin.customers.verify', $c) }}" class="flex gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="identity_status" class="input-clean px-2.5 py-1.5 text-xs flex-1">
                                <option value="verified" @selected($c->identity_status === 'verified')>ID Terverifikasi</option>
                                <option value="pending" @selected($c->identity_status === 'pending')>Pending</option>
                                <option value="rejected" @selected($c->identity_status === 'rejected')>Ditolak</option>
                            </select>
                            <button type="submit" class="btn-secondary px-3 py-1.5 text-xs shrink-0 cursor-pointer">Update ID</button>
                        </form>

                        <form method="POST" action="{{ route('admin.customers.points', $c) }}" class="flex gap-2">
                            @csrf
                            <input type="number" name="points" min="10" max="2000" value="50" class="input-clean w-20 px-2.5 py-1.5 text-xs font-bold">
                            <input type="text" name="reason" required placeholder="Alasan bonus poin..." class="input-clean px-2.5 py-1.5 text-xs flex-1">
                            <button type="submit" class="btn-primary px-3 py-1.5 text-xs shrink-0 cursor-pointer">+ Poin</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="surface-card p-10 text-center text-sm text-muted">Tidak ada data pelanggan.</div>
            @endforelse
        </div>

        {{ $customers->links() }}
    </div>
@endsection
