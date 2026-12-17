@extends('layouts.app')

@section('title', 'Testimoni & Ulasan — Rental Mobil Flobamora Jogja')

@section('content')
    <section class="py-10 lg:py-14" x-data="{ showForm: {{ $selectedBookingId || $eligibleBookings->isNotEmpty() ? 'true' : 'false' }}, rating: 5, labels: {1:'Kurang', 2:'Cukup', 3:'Baik', 4:'Memuaskan', 5:'Sangat Memuaskan'} }">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-heading">Ulasan Pelanggan Terbaru</h1>
                    <p class="text-sm text-muted mt-1">
                        Rata-rata <strong class="text-heading">{{ number_format($avgRating, 1, ',', '.') }} ★</strong> dari {{ $totalCount }} penyewaan terverifikasi. Bagikan ulasan untuk bonus <strong>+25 Poin</strong>.
                    </p>
                </div>
                @auth
                    @if($eligibleBookings->isNotEmpty())
                        <button type="button" @click="showForm = !showForm" class="btn-primary px-4 py-2.5 text-xs sm:text-sm cursor-pointer self-start sm:self-auto">
                            <span x-text="showForm ? 'Tutup Form' : '+ Tulis Ulasan (+25 Poin)'"></span>
                        </button>
                    @endif
                @else
                    <a href="{{ route('auth.index', ['tab' => 'login']) }}" class="btn-secondary px-4 py-2 text-xs sm:text-sm self-start sm:self-auto">
                        Masuk untuk Mengulas
                    </a>
                @endauth
            </div>

            @auth
                @if($eligibleBookings->isNotEmpty())
                    <div x-show="showForm" x-cloak class="surface-card p-6 max-w-2xl">
                        <form method="POST" action="{{ route('reviews.store') }}" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                                <div>
                                    <label class="block text-xs font-bold text-body mb-1.5">Transaksi Selesai</label>
                                    <select name="booking_id" required class="input-clean px-3 py-2.5 text-sm">
                                        @foreach($eligibleBookings as $eb)
                                            <option value="{{ $eb->id }}" @selected((string) $selectedBookingId === (string) $eb->id)>
                                                {{ $eb->booking_code }} — {{ $eb->vehicle?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-body mb-1.5">Rating (<span x-text="labels[rating]"></span>)</label>
                                    <input type="hidden" name="rating" :value="rating">
                                    <div class="flex items-center gap-1 py-1">
                                        <template x-for="star in [1,2,3,4,5]" :key="star">
                                            <button type="button" @click="rating = star"
                                                    class="text-2xl leading-none cursor-pointer transition hover:scale-110"
                                                    :class="star <= rating ? 'text-amber-500' : 'text-slate-300 dark:text-slate-600'">★</button>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <textarea name="comment" rows="3" required minlength="10"
                                      placeholder="Ceritakan pengalaman Anda menggunakan armada Flobamora Jogja..."
                                      class="input-clean px-3.5 py-2.5 text-sm">{{ old('comment') }}</textarea>

                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <label class="inline-flex items-center gap-2 text-xs text-muted cursor-pointer">
                                    <input type="checkbox" name="show_on_home" value="1" checked class="accent-forest-900">
                                    Tampilkan di Beranda
                                </label>
                                <button type="submit" class="btn-primary px-5 py-2.5 text-xs sm:text-sm cursor-pointer">
                                    Kirim Ulasan (+25 Poin)
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            @endauth

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($reviews as $rev)
                    <article class="surface-card p-6 flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-amber-500 font-bold">{{ str_repeat('★', $rev->rating) }}</span>
                                <span class="font-semibold text-forest-800 dark:text-emerald-400">{{ $rev->vehicle?->name }}</span>
                            </div>
                            <p class="text-sm text-body leading-relaxed">"{{ $rev->comment }}"</p>
                            @if($rev->admin_reply)
                                <div class="surface-subtle rounded-lg p-3 text-xs text-muted">
                                    <strong class="text-heading">Admin:</strong> {{ $rev->admin_reply }}
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 pt-4 border-t border-soft">
                            <div class="w-9 h-9 rounded-full bg-forest-900 dark:bg-forest-700 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                {{ $rev->user?->initials ?? 'FL' }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-heading truncate">{{ $rev->user?->name }}</p>
                                <p class="text-xs text-muted truncate">{{ $rev->user?->member_level_label }} • {{ $rev->created_at->translatedFormat('d M Y') }}</p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{ $reviews->links() }}
        </div>
    </section>
@endsection
