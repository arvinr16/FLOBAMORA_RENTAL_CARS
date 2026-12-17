@extends('layouts.app')

@section('title', 'Detail Booking ' . $booking->booking_code . ' — Flobamora Jogja')

@section('content')
    <section class="py-10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <a href="{{ auth()->user()->isStaff() ? route('admin.bookings.index') : route('account.index') }}"
                       class="text-xs font-bold text-forest-800 dark:text-emerald-400 hover:underline">&larr; Kembali</a>
                    <h1 class="text-2xl font-extrabold text-heading mt-1 font-mono">{{ $booking->booking_code }}</h1>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('booking.invoice', $booking) }}" target="_blank" class="btn-secondary px-4 py-2 text-xs">Cetak Invoice</a>
                    @if($booking->status === 'completed' && ! $booking->review)
                        <a href="{{ route('reviews.index', ['booking' => $booking->id]) }}" class="btn-primary px-4 py-2 text-xs">Beri Ulasan (+25 Pt)</a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 space-y-5">
                    <div class="surface-card p-6 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-soft">
                            <span class="text-sm font-extrabold text-heading">Informasi Sewa</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-forest-100 dark:bg-emerald-950 text-forest-900 dark:text-emerald-300">
                                {{ $booking->status_label }}
                            </span>
                        </div>
                        <div class="flex gap-4 items-center">
                            <img src="{{ $booking->vehicle->image_url }}" alt="{{ $booking->vehicle->name }}" class="w-24 h-16 object-cover rounded-xl shrink-0">
                            <div>
                                <h2 class="text-base font-extrabold text-heading">{{ $booking->vehicle->name }}</h2>
                                <p class="text-xs text-muted">{{ $booking->service_summary }} • {{ $booking->duration_days }} Hari</p>
                                <p class="text-xs text-body mt-0.5">{{ $booking->start_date->translatedFormat('d M') }}–{{ $booking->end_date->translatedFormat('d M Y') }} • {{ $booking->pickup_location }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2 pt-2 border-t border-soft text-xs">
                            @if($booking->ktp_path)
                                <a href="{{ route('documents.booking', [$booking, 'ktp']) }}" target="_blank" class="btn-secondary px-3 py-1.5 text-xs">e-KTP (AES-256)</a>
                            @endif
                            @if($booking->sim_path)
                                <a href="{{ route('documents.booking', [$booking, 'sim']) }}" target="_blank" class="btn-secondary px-3 py-1.5 text-xs">SIM A (AES-256)</a>
                            @endif
                            @if($booking->payment_proof_path)
                                <a href="{{ route('documents.booking', [$booking, 'payment']) }}" target="_blank" class="btn-secondary px-3 py-1.5 text-xs">Bukti Bayar</a>
                            @endif
                        </div>

                        @if($booking->user_id === auth()->id() && in_array($booking->payment_status, ['unpaid', 'pending_verification']) && $booking->status !== 'cancelled')
                            <form method="POST" action="{{ route('booking.payment-proof', $booking) }}" enctype="multipart/form-data" class="pt-4 border-t border-soft space-y-2.5">
                                @csrf
                                <p class="text-xs text-muted">Unggah bukti transfer ({{ $booking->payment_method_label }} — BCA 8465-0192-33 a.n. Flobamora Jogja):</p>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required class="input-clean p-1.5 text-xs">
                                    <button type="submit" class="btn-primary px-4 py-2 text-xs shrink-0 cursor-pointer">Unggah</button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-5 surface-card p-6 space-y-3 self-start">
                    <h2 class="text-sm font-extrabold text-heading pb-2 border-b border-soft">Ringkasan Biaya</h2>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-muted">Sewa Dasar</span><span class="font-semibold text-heading">Rp {{ number_format($booking->base_price, 0, ',', '.') }}</span></div>
                        @if($booking->driver_fee > 0)
                            <div class="flex justify-between"><span class="text-muted">Sopir Jogja</span><span class="font-semibold text-heading">Rp {{ number_format($booking->driver_fee, 0, ',', '.') }}</span></div>
                        @endif
                        @if($booking->tour_fee > 0)
                            <div class="flex justify-between"><span class="text-muted">Paket Tour</span><span class="font-semibold text-heading">Rp {{ number_format($booking->tour_fee, 0, ',', '.') }}</span></div>
                        @endif
                        @if($booking->member_discount_amount + $booking->promo_discount_amount + $booking->voucher_discount_amount > 0)
                            <div class="flex justify-between text-forest-700 dark:text-emerald-400 font-semibold">
                                <span>Total Diskon</span>
                                <span>-Rp {{ number_format($booking->member_discount_amount + $booking->promo_discount_amount + $booking->voucher_discount_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="pt-3 border-t border-soft flex justify-between items-baseline">
                        <span class="font-bold text-heading">Total</span>
                        <span class="text-xl font-extrabold text-heading">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                    </div>
                    <p class="text-xs text-muted">Status bayar: <strong class="uppercase text-heading">{{ str_replace('_', ' ', $booking->payment_status) }}</strong> • +{{ $booking->points_earned }} Poin</p>
                </div>
            </div>
        </div>
    </section>
@endsection
