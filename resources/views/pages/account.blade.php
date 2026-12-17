@extends('layouts.app')

@section('title', 'Akun Saya — Rental Mobil Flobamora Jogja')

@section('content')
    <section class="py-10 lg:py-12" x-data="{ tab: 'bookings', showProfile: false, copiedRef: false }">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            @if($user->isPointsExpiringSoon())
                <div class="rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 px-4 py-3 text-xs sm:text-sm text-amber-900 dark:text-amber-200 flex flex-wrap items-center justify-between gap-2">
                    <span>Saldo <strong>{{ number_format($user->loyalty_points, 0, ',', '.') }} Poin</strong> berakhir pada <strong>{{ $user->points_expire_at->translatedFormat('d M Y') }}</strong>.</span>
                    <button type="button" @click="tab = 'loyalty'" class="font-bold underline cursor-pointer">Tukar Sekarang</button>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-8 surface-card p-6 flex flex-col justify-between gap-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            <div class="w-12 h-12 rounded-full bg-forest-900 dark:bg-forest-700 text-white font-extrabold flex items-center justify-center shrink-0">
                                {{ $user->initials }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="text-xl font-extrabold text-heading truncate">{{ $user->name }}</h1>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold
                                        {{ $user->member_level === 'gold' ? 'bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200' : 'bg-forest-100 dark:bg-emerald-950 text-forest-900 dark:text-emerald-300' }}">
                                        {{ $user->member_level_label }}
                                    </span>
                                </div>
                                <p class="text-xs text-muted mt-0.5 truncate">
                                    {{ $user->segment_label }} • {{ $user->customer_code }} • {{ $user->identity_status === 'verified' ? 'KTP/SIM Terverifikasi' : 'Belum Verifikasi KTP' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($user->referral_code)
                                <button type="button"
                                        @click="navigator.clipboard.writeText('{{ $user->referral_code }}'); copiedRef = true; setTimeout(() => copiedRef = false, 2000)"
                                        class="btn-secondary px-3 py-1.5 text-xs font-mono cursor-pointer">
                                    <span x-show="!copiedRef">{{ $user->referral_code }}</span>
                                    <span x-show="copiedRef" x-cloak>Tersalin ✓</span>
                                </button>
                            @endif
                            <button type="button" @click="showProfile = true" class="btn-secondary px-3 py-1.5 text-xs cursor-pointer">Edit Profil</button>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex justify-between text-[11px] font-semibold text-muted">
                            <span>Bronze</span>
                            <span>Silver (250 Pt • 5%)</span>
                            <span>Gold (750+ Pt • 10%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-black/5 dark:bg-white/10 overflow-hidden">
                            <div class="h-full rounded-full {{ $user->member_level === 'gold' ? 'bg-amber-500' : 'bg-forest-700' }}"
                                 style="width: {{ $user->progress_percent }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-4 rounded-2xl bg-forest-900 dark:bg-[#133222] text-white p-6 flex flex-col justify-between gap-4">
                    <div class="flex items-center justify-between text-xs text-emerald-100/80">
                        <span>Saldo Poin Loyalitas</span>
                        @if($user->points_expire_at)
                            <span>s/d {{ $user->points_expire_at->translatedFormat('d M Y') }}</span>
                        @endif
                    </div>
                    <div>
                        <p class="text-3xl font-extrabold">{{ number_format($user->loyalty_points, 0, ',', '.') }} Poin</p>
                        <p class="text-xs text-emerald-100/80 mt-0.5">
                            Setara potongan Rp {{ number_format(floor($user->loyalty_points / 100) * 10000, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('booking.create') }}" class="flex-1 py-2 rounded-lg bg-white text-forest-900 text-xs font-bold text-center hover:bg-forest-50 transition">
                            + Booking
                        </a>
                        <button type="button" @click="tab = 'loyalty'" class="flex-1 py-2 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-bold cursor-pointer transition">
                            Tukar Poin
                        </button>
                    </div>
                </div>
            </div>

            <div class="border-b border-soft flex items-center gap-6 overflow-x-auto">
                <button type="button" @click="tab = 'bookings'"
                        class="pb-3 text-sm font-bold border-b-2 whitespace-nowrap transition cursor-pointer"
                        :class="tab === 'bookings' ? 'border-forest-900 dark:border-emerald-400 text-heading' : 'border-transparent text-muted hover:text-heading'">
                    Riwayat Sewa ({{ $bookings->count() }})
                </button>
                <button type="button" @click="tab = 'loyalty'"
                        class="pb-3 text-sm font-bold border-b-2 whitespace-nowrap transition cursor-pointer"
                        :class="tab === 'loyalty' ? 'border-forest-900 dark:border-emerald-400 text-heading' : 'border-transparent text-muted hover:text-heading'">
                    Tukar Poin &amp; Voucher ({{ $vouchers->where('status', 'active')->count() }})
                </button>
                <button type="button" @click="tab = 'activity'"
                        class="pb-3 text-sm font-bold border-b-2 whitespace-nowrap transition cursor-pointer"
                        :class="tab === 'activity' ? 'border-forest-900 dark:border-emerald-400 text-heading' : 'border-transparent text-muted hover:text-heading'">
                    Notifikasi &amp; Mutasi
                    @if($notifications->where('is_read', false)->count() > 0)
                        <span class="ml-1 px-1.5 py-0.5 rounded-full bg-amber-500 text-white text-[10px]">{{ $notifications->where('is_read', false)->count() }}</span>
                    @endif
                </button>
            </div>

            <div x-show="tab === 'bookings'" x-cloak class="space-y-6">
                <div class="surface-card overflow-hidden">
                    @if($bookings->isEmpty())
                        <div class="p-10 text-center space-y-3">
                            <p class="font-bold text-heading">Belum ada riwayat sewa.</p>
                            <a href="{{ route('catalog') }}" class="btn-primary px-5 py-2.5 text-xs">Lihat Armada</a>
                        </div>
                    @else
                        <div class="divide-y divide-[var(--border-soft)]">
                            @foreach($bookings as $b)
                                <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-heading">{{ $b->booking_code }}</span>
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold
                                                {{ $b->status === 'completed' ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-900 dark:text-emerald-300' : ($b->status === 'cancelled' ? 'bg-red-100 dark:bg-red-950 text-red-800 dark:text-red-300' : 'bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-300') }}">
                                                {{ $b->status_label }}
                                            </span>
                                        </div>
                                        <p class="text-sm font-bold text-heading">{{ $b->vehicle?->name }} <span class="font-normal text-muted">• {{ $b->service_summary }}</span></p>
                                        <p class="text-xs text-muted">{{ $b->start_date->translatedFormat('d M') }}–{{ $b->end_date->translatedFormat('d M Y') }} ({{ $b->duration_days }} Hr)</p>
                                    </div>

                                    <div class="flex items-center justify-between sm:justify-end gap-3">
                                        <span class="text-sm font-extrabold text-heading">Rp {{ number_format($b->total_price, 0, ',', '.') }}</span>
                                        <div class="flex items-center gap-2">
                                            @if($b->status === 'completed' && ! $b->review)
                                                <a href="{{ route('reviews.index', ['booking' => $b->id]) }}"
                                                   class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">
                                                    Ulas (+25 Pt)
                                                </a>
                                            @endif
                                            <a href="{{ route('booking.show', $b) }}" class="btn-secondary px-3 py-1.5 text-xs">Detail</a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if($recommendedVehicle)
                    <div class="surface-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <img src="{{ $recommendedVehicle->image_url }}" alt="{{ $recommendedVehicle->name }}" class="w-20 h-14 object-cover rounded-lg shrink-0">
                            <div>
                                <span class="text-[11px] font-bold text-forest-800 dark:text-emerald-400">Rekomendasi untuk Anda</span>
                                <p class="text-sm font-extrabold text-heading">Paket Mingguan {{ $recommendedVehicle->name }} — Hemat 12%</p>
                            </div>
                        </div>
                        <a href="{{ route('booking.create', ['vehicle' => $recommendedVehicle->slug, 'layanan' => 'mingguan']) }}" class="btn-primary px-4 py-2 text-xs shrink-0">
                            Pesan
                        </a>
                    </div>
                @endif
            </div>

            <div x-show="tab === 'loyalty'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4 self-start">
                    <div class="surface-card p-5 flex flex-col justify-between gap-4">
                        <div>
                            <span class="text-xs font-bold text-forest-800 dark:text-emerald-400">100 Poin</span>
                            <h3 class="text-base font-extrabold text-heading mt-1">Potongan Rp 10.000</h3>
                            <p class="text-xs text-muted mt-1">Langsung terbit (Tertukar) dan siap dipakai di booking berikutnya.</p>
                        </div>
                        <form method="POST" action="{{ route('account.redeem') }}">
                            @csrf
                            <input type="hidden" name="reward_type" value="discount_10k">
                            <button type="submit" class="btn-primary w-full py-2.5 text-xs cursor-pointer">Tukar 100 Poin</button>
                        </form>
                    </div>

                    <div class="surface-card p-5 flex flex-col justify-between gap-4">
                        <div>
                            <span class="text-xs font-bold text-amber-600 dark:text-amber-400">400 Poin</span>
                            <h3 class="text-base font-extrabold text-heading mt-1">Gratis Sopir 1 Hari</h3>
                            <p class="text-xs text-muted mt-1">Senilai Rp 150.000. Diverifikasi jadwal sopirnya oleh Admin Sleman.</p>
                        </div>
                        <form method="POST" action="{{ route('account.redeem') }}">
                            @csrf
                            <input type="hidden" name="reward_type" value="free_driver_1d">
                            <button type="submit" class="w-full py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold cursor-pointer transition">Tukar 400 Poin</button>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-5 surface-card p-5 space-y-3">
                    <h3 class="text-sm font-extrabold text-heading">Voucher &amp; Hadiah Saya</h3>
                    @forelse($vouchers as $v)
                        <div class="surface-subtle rounded-xl p-3.5 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-heading">{{ $v->code }}</span>
                                <span class="text-[10px] font-bold text-forest-800 dark:text-emerald-400">{{ $v->status_label }}</span>
                            </div>
                            <p class="text-xs text-body">{{ $v->title }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-muted py-4 text-center">Belum ada voucher aktif.</p>
                    @endforelse
                </div>
            </div>

            <div x-show="tab === 'activity'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="surface-card p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-heading">Notifikasi Otomatis (WA &amp; Email)</h3>
                        @if($notifications->where('is_read', false)->count() > 0)
                            <form method="POST" action="{{ route('account.notifications.read') }}">
                                @csrf
                                <button type="submit" class="text-xs font-bold text-forest-800 dark:text-emerald-400 hover:underline cursor-pointer">Tandai Dibaca</button>
                            </form>
                        @endif
                    </div>
                    <div class="space-y-2.5">
                        @forelse($notifications as $n)
                            <div class="surface-subtle rounded-xl p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-heading">{{ $n->title }}</span>
                                    <span class="text-[10px] font-mono uppercase text-muted">{{ $n->channel }}</span>
                                </div>
                                <p class="text-xs text-muted mt-1">{{ $n->message }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-muted text-center py-4">Belum ada notifikasi.</p>
                        @endforelse
                    </div>
                </div>

                <div class="surface-card p-5 space-y-3">
                    <h3 class="text-sm font-extrabold text-heading">Mutasi Poin Loyalitas</h3>
                    <div class="space-y-2.5">
                        @forelse($pointLogs as $log)
                            <div class="surface-subtle rounded-xl p-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-heading truncate">{{ $log->description }}</p>
                                    <p class="text-[11px] text-muted">{{ $log->created_at->translatedFormat('d M Y') }} • Saldo {{ number_format($log->balance_after, 0, ',', '.') }} Pt</p>
                                </div>
                                <span class="font-mono text-xs font-extrabold shrink-0 {{ $log->points >= 0 ? 'text-forest-700 dark:text-emerald-400' : 'text-red-500' }}">
                                    {{ $log->points >= 0 ? '+' : '' }}{{ $log->points }}
                                </span>
                            </div>
                        @empty
                            <p class="text-xs text-muted text-center py-4">Belum ada mutasi poin.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div x-show="showProfile" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
            <div @click.away="showProfile = false" class="surface-card max-w-md w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-soft">
                    <h3 class="text-base font-extrabold text-heading">Edit Profil &amp; Dokumen</h3>
                    <button @click="showProfile = false" class="text-xl text-muted cursor-pointer">&times;</button>
                </div>
                <form method="POST" action="{{ route('account.update') }}" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-bold text-body mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ $user->name }}" required class="input-clean px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">WhatsApp</label>
                            <input type="text" name="phone" value="{{ $user->phone }}" required class="input-clean px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Segmen</label>
                            <select name="segment" class="input-clean px-3 py-2 text-sm">
                                <option value="wisatawan" @selected($user->segment === 'wisatawan')>Wisatawan</option>
                                <option value="instansi" @selected($user->segment === 'instansi')>Instansi</option>
                                <option value="mahasiswa" @selected($user->segment === 'mahasiswa')>Mahasiswa</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Tanggal Lahir</label>
                            <input type="date" name="birth_date" value="{{ $user->birth_date?->format('Y-m-d') }}" class="input-clean px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Instansi / Kampus</label>
                            <input type="text" name="institution_name" value="{{ $user->institution_name }}" class="input-clean px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 pt-2 border-t border-soft text-xs">
                        <div>
                            <label class="block font-bold text-body mb-1">e-KTP (AES-256)</label>
                            <input type="file" name="ktp_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-muted">
                        </div>
                        <div>
                            <label class="block font-bold text-body mb-1">SIM A (AES-256)</label>
                            <input type="file" name="sim_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-muted">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showProfile = false" class="btn-secondary px-4 py-2 text-xs cursor-pointer">Batal</button>
                        <button type="submit" class="btn-primary px-5 py-2 text-xs cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
