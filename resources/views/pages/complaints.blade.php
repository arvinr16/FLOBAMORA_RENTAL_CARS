@extends('layouts.app')

@section('title', 'Pusat Pengaduan & Tiket Keluhan — Flobamora Jogja')

@section('content')
    <section class="py-10 lg:py-14" x-data="{ showForm: false }">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-heading">Pusat Pengaduan &amp; Tiket</h1>
                    <p class="text-sm text-muted mt-1">Setiap keluhan tercatat resmi dengan <strong>Target Respons 1×24 Jam</strong> oleh Admin PIC Sleman.</p>
                </div>
                @auth
                    <button type="button" @click="showForm = !showForm" class="btn-primary px-4 py-2.5 text-xs sm:text-sm cursor-pointer self-start sm:self-auto">
                        <span x-text="showForm ? 'Tutup Form' : '+ Buat Tiket Baru'"></span>
                    </button>
                @else
                    <a href="{{ route('auth.index', ['tab' => 'login']) }}" class="btn-primary px-4 py-2.5 text-xs sm:text-sm self-start sm:self-auto">
                        Masuk untuk Buat Tiket
                    </a>
                @endauth
            </div>

            @auth
                <div x-show="showForm" x-cloak class="surface-card p-6">
                    <form method="POST" action="{{ route('complaints.store') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-body mb-1.5">Booking Terkait (Opsional)</label>
                                <select name="booking_id" class="input-clean px-3 py-2.5 text-sm">
                                    <option value="">-- Umum --</option>
                                    @foreach($bookings as $b)
                                        <option value="{{ $b->id }}">{{ $b->booking_code }} — {{ $b->vehicle?->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-body mb-1.5">Kategori Kendala</label>
                                <select name="category" required class="input-clean px-3 py-2.5 text-sm">
                                    <option value="Kebersihan / Kondisi Teknis Unit">Kebersihan / Kondisi Teknis Unit</option>
                                    <option value="Pelayanan Sopir">Pelayanan Sopir</option>
                                    <option value="Pengantaran & Ketepatan Waktu">Pengantaran &amp; Ketepatan Waktu</option>
                                    <option value="Administrasi / Faktur">Administrasi / Faktur</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                        </div>
                        <input type="text" name="subject" value="{{ old('subject') }}" required placeholder="Judul singkat kendala..." class="input-clean px-3.5 py-2.5 text-sm">
                        <textarea name="description" rows="3" required minlength="10" placeholder="Jelaskan kendala Anda..." class="input-clean px-3.5 py-2.5 text-sm">{{ old('description') }}</textarea>
                        <div class="flex justify-end">
                            <button type="submit" class="btn-primary px-5 py-2.5 text-xs sm:text-sm cursor-pointer">Kirim Tiket Keluhan</button>
                        </div>
                    </form>
                </div>

                <div class="space-y-4">
                    @forelse($complaints as $ticket)
                        <article class="surface-card p-5 sm:p-6 space-y-4" x-data="{ showEscalate: false }">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-heading">{{ $ticket->ticket_code }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold
                                            {{ $ticket->status === 'selesai' ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-900 dark:text-emerald-300' : ($ticket->status === 'eskalasi_owner' ? 'bg-red-100 dark:bg-red-950 text-red-800 dark:text-red-300' : 'bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-300') }}">
                                            {{ $ticket->status_label }}
                                        </span>
                                        <span class="text-xs text-muted">{{ $ticket->category }}</span>
                                    </div>
                                    <h2 class="text-base font-extrabold text-heading">{{ $ticket->subject }}</h2>
                                </div>
                                @if($ticket->response_minutes !== null)
                                    <span class="text-xs font-semibold text-forest-800 dark:text-emerald-400 shrink-0">
                                        Respons: {{ $ticket->formatted_response_time }}
                                    </span>
                                @endif
                            </div>

                            <p class="text-sm text-body">{{ $ticket->description }}</p>

                            @if($ticket->admin_response)
                                <div class="surface-subtle rounded-xl p-4 text-xs sm:text-sm space-y-1">
                                    <span class="font-bold text-heading block">Tindak Lanjut Admin ({{ $ticket->assignedAdmin?->name ?? 'Markus Yoseph' }}):</span>
                                    <p class="text-body">"{{ $ticket->admin_response }}"</p>
                                    @if($ticket->compensation_points > 0)
                                        <p class="text-xs font-bold text-amber-600 dark:text-amber-400">Kompensasi: +{{ $ticket->compensation_points }} Poin</p>
                                    @endif
                                </div>
                            @endif

                            @if($ticket->owner_decision)
                                <div class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 p-4 text-xs sm:text-sm space-y-1">
                                    <span class="font-bold text-amber-900 dark:text-amber-200 block">Keputusan Akhir Owner ({{ $ticket->ownerDecider?->name ?? 'Rustam' }}):</span>
                                    <p class="text-amber-900 dark:text-amber-100">"{{ $ticket->owner_decision }}"</p>
                                </div>
                            @endif

                            @if(in_array($ticket->status, ['diproses', 'menunggu_konfirmasi']) && $ticket->admin_response)
                                <div class="pt-3 border-t border-soft flex flex-wrap items-center gap-2.5">
                                    <form method="POST" action="{{ route('complaints.satisfaction', $ticket) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="satisfied">
                                        <button type="submit" class="btn-primary px-4 py-2 text-xs cursor-pointer">Puas — Tutup Selesai</button>
                                    </form>
                                    <button type="button" @click="showEscalate = !showEscalate"
                                            class="btn-secondary px-4 py-2 text-xs text-red-600 dark:text-red-400 cursor-pointer">
                                        Belum Puas — Eskalasi ke Owner
                                    </button>
                                </div>
                                <form x-show="showEscalate" x-cloak method="POST" action="{{ route('complaints.satisfaction', $ticket) }}" class="space-y-2.5 pt-2">
                                    @csrf
                                    <input type="hidden" name="decision" value="escalate">
                                    <textarea name="escalation_reason" rows="2" required placeholder="Alasan eskalasi ke Owner..." class="input-clean px-3 py-2 text-xs"></textarea>
                                    <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-bold cursor-pointer">Kirim ke Owner</button>
                                </form>
                            @endif
                        </article>
                    @empty
                        <div class="surface-card p-10 text-center text-sm text-muted">
                            Belum ada tiket keluhan. Klik <strong>+ Buat Tiket Baru</strong> bila membutuhkan bantuan.
                        </div>
                    @endforelse
                </div>
            @else
                <div class="surface-card p-10 text-center space-y-3">
                    <p class="text-sm text-muted">Masuk ke akun Anda untuk membuat dan memantau status tiket keluhan secara real-time.</p>
                    <a href="{{ route('auth.index', ['tab' => 'login']) }}" class="btn-primary px-5 py-2.5 text-xs">Masuk ke Akun</a>
                </div>
            @endauth
        </div>
    </section>
@endsection
