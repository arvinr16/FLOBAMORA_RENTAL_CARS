@extends('layouts.app')

@section('title', 'Invoice ' . $booking->invoice_number . ' — Flobamora Jogja')

@section('content')
    <section class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6">
            <div class="flex justify-between items-center mb-4 no-print">
                <a href="{{ route('booking.show', $booking) }}" class="btn-secondary px-4 py-2 text-xs">&larr; Kembali</a>
                <button onclick="window.print()" class="btn-primary px-4 py-2 text-xs cursor-pointer">Cetak / PDF</button>
            </div>

            <div class="surface-card p-6 sm:p-10 space-y-6">
                <div class="flex flex-col sm:flex-row justify-between gap-4 pb-5 border-b border-soft">
                    <div>
                        <h1 class="text-lg font-extrabold text-heading">RENTAL MOBIL FLOBAMORA JOGJA</h1>
                        <p class="text-xs text-muted mt-1">Pucanganom RT.08/RW.27, Wedomartani, Ngemplak, Sleman, DIY 55584</p>
                    </div>
                    <div class="sm:text-right">
                        <p class="font-mono font-bold text-sm text-heading">{{ $booking->invoice_number }}</p>
                        <p class="text-xs text-muted">{{ $booking->created_at->translatedFormat('d F Y') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm">
                    <div>
                        <span class="text-[11px] font-bold uppercase text-muted">Pelanggan</span>
                        <p class="font-bold text-heading mt-0.5">{{ $booking->user->name }}</p>
                        <p class="text-muted">{{ $booking->user->email }} • {{ $booking->user->phone }}</p>
                    </div>
                    <div class="sm:text-right">
                        <span class="text-[11px] font-bold uppercase text-muted">Booking</span>
                        <p class="font-mono font-bold text-heading mt-0.5">{{ $booking->booking_code }}</p>
                        <p class="text-muted">{{ $booking->start_date->translatedFormat('d M') }}–{{ $booking->end_date->translatedFormat('d M Y') }}</p>
                    </div>
                </div>

                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-y border-soft text-left text-xs uppercase text-muted">
                            <th class="py-2.5">Layanan</th>
                            <th class="py-2.5 text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--border-soft)]">
                        <tr>
                            <td class="py-3 text-heading font-medium">{{ $booking->vehicle->name }} ({{ $booking->duration_days }} Hr)</td>
                            <td class="py-3 text-right font-semibold text-heading">Rp {{ number_format($booking->base_price, 0, ',', '.') }}</td>
                        </tr>
                        @if($booking->driver_fee > 0)
                            <tr><td class="py-3 text-body">Sopir Lokal Jogja</td><td class="py-3 text-right font-semibold text-heading">Rp {{ number_format($booking->driver_fee, 0, ',', '.') }}</td></tr>
                        @endif
                        @if($booking->tour_fee > 0)
                            <tr><td class="py-3 text-body">Paket Tour Jogja</td><td class="py-3 text-right font-semibold text-heading">Rp {{ number_format($booking->tour_fee, 0, ',', '.') }}</td></tr>
                        @endif
                        @if($booking->member_discount_amount + $booking->promo_discount_amount + $booking->voucher_discount_amount > 0)
                            <tr class="text-forest-700 dark:text-emerald-400">
                                <td class="py-3">Total Diskon Member / Promo / Voucher</td>
                                <td class="py-3 text-right font-semibold">-Rp {{ number_format($booking->member_discount_amount + $booking->promo_discount_amount + $booking->voucher_discount_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-soft">
                            <td class="py-4 font-extrabold text-heading">TOTAL</td>
                            <td class="py-4 text-right text-lg font-extrabold text-heading">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </section>
@endsection
