@extends('layouts.admin')

@section('title', 'Pemesanan & Verifikasi — CRM Flobamora')
@section('page_title', 'Pemesanan & Verifikasi')
@section('page_subtitle', 'Verifikasi KTP/SIM terenkripsi, konfirmasi pembayaran, dan selesaikan transaksi untuk kredit poin otomatis.')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap gap-2">
            @foreach(['semua' => 'Semua', 'pending' => 'Menunggu', 'confirmed' => 'Terjadwal', 'ongoing' => 'Berjalan', 'completed' => 'Selesai', 'cancelled' => 'Batal'] as $k => $lbl)
                <a href="{{ route('admin.bookings.index', ['status' => $k]) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold border transition
                   {{ $status === $k ? 'bg-forest-900 dark:bg-forest-700 text-white border-transparent' : 'border-soft text-muted hover:text-heading' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        <div class="space-y-4">
            @forelse($bookings as $b)
                <div class="surface-card p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-soft">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-extrabold text-heading">{{ $b->booking_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-forest-100 dark:bg-emerald-950 text-forest-900 dark:text-emerald-300">{{ $b->status_label }}</span>
                                <span class="text-xs text-muted">{{ $b->user?->name }} ({{ $b->user?->segment_label }})</span>
                            </div>
                            <p class="text-xs text-muted mt-1">{{ $b->vehicle?->name }} • {{ $b->start_date->translatedFormat('d M') }}–{{ $b->end_date->translatedFormat('d M Y') }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-extrabold text-sm text-heading mr-1">Rp {{ number_format($b->total_price, 0, ',', '.') }}</span>
                            @if($b->ktp_path)
                                <a href="{{ route('documents.booking', [$b, 'ktp']) }}" target="_blank" class="btn-secondary px-2.5 py-1 text-[11px]">KTP</a>
                            @endif
                            @if($b->sim_path)
                                <a href="{{ route('documents.booking', [$b, 'sim']) }}" target="_blank" class="btn-secondary px-2.5 py-1 text-[11px]">SIM</a>
                            @endif
                            <a href="{{ route('booking.invoice', $b) }}" target="_blank" class="btn-secondary px-2.5 py-1 text-[11px]">Invoice</a>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.bookings.status', $b) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                        @csrf
                        @method('PATCH')
                        <div class="lg:col-span-3">
                            <label class="block text-[11px] text-muted mb-1">Status</label>
                            <select name="status" class="input-clean px-2.5 py-2 text-xs">
                                <option value="pending" @selected($b->status === 'pending')>Menunggu Verifikasi</option>
                                <option value="confirmed" @selected($b->status === 'confirmed')>Terjadwal</option>
                                <option value="ongoing" @selected($b->status === 'ongoing')>Sedang Berjalan</option>
                                <option value="completed" @selected($b->status === 'completed')>Selesai (+Poin)</option>
                                <option value="cancelled" @selected($b->status === 'cancelled')>Dibatalkan</option>
                            </select>
                        </div>
                        <div class="lg:col-span-2">
                            <label class="block text-[11px] text-muted mb-1">Dokumen</label>
                            <select name="document_status" class="input-clean px-2.5 py-2 text-xs">
                                <option value="pending" @selected($b->document_status === 'pending')>Pending</option>
                                <option value="verified" @selected($b->document_status === 'verified')>Terverifikasi</option>
                                <option value="rejected" @selected($b->document_status === 'rejected')>Ditolak</option>
                            </select>
                        </div>
                        <div class="lg:col-span-2">
                            <label class="block text-[11px] text-muted mb-1">Pembayaran</label>
                            <select name="payment_status" class="input-clean px-2.5 py-2 text-xs">
                                <option value="unpaid" @selected($b->payment_status === 'unpaid')>Belum Bayar</option>
                                <option value="pending_verification" @selected($b->payment_status === 'pending_verification')>Cek Bayar</option>
                                <option value="paid" @selected($b->payment_status === 'paid')>Lunas</option>
                                <option value="invoiced" @selected($b->payment_status === 'invoiced')>Invoiced</option>
                                <option value="refunded" @selected($b->payment_status === 'refunded')>Refund</option>
                            </select>
                        </div>
                        <div class="lg:col-span-3">
                            <label class="block text-[11px] text-muted mb-1">Catatan</label>
                            <input type="text" name="admin_notes" value="{{ $b->admin_notes }}" placeholder="Catatan..." class="input-clean px-2.5 py-2 text-xs">
                        </div>
                        <div class="lg:col-span-2">
                            <button type="submit" class="btn-primary w-full py-2 text-xs cursor-pointer">Simpan</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="surface-card p-10 text-center text-sm text-muted">Tidak ada pemesanan.</div>
            @endforelse
        </div>

        {{ $bookings->links() }}
    </div>
@endsection
