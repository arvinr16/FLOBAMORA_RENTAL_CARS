@extends('layouts.app')

@section('title', 'Masuk & Daftar — Rental Mobil Flobamora Jogja')

@section('content')
    @php
        $initialTab = session('auth_tab', $activeTab ?? 'login');
    @endphp
    <section class="py-12 lg:py-16" x-data="{ tab: '{{ $initialTab }}', loginEmail: '{{ old('email', '') }}', loginPassword: '' }">
        <div class="max-w-lg mx-auto px-4 sm:px-6 space-y-6">
            <div class="text-center space-y-1.5">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-heading">Akun Flobamora Jogja</h1>
                <p class="text-xs sm:text-sm text-muted">Satu akun untuk booking cepat, riwayat sewa, &amp; poin loyalitas.</p>
            </div>

            <div class="surface-card p-6 sm:p-8">
                <div class="grid grid-cols-2 border-b border-soft mb-6">
                    <button type="button" @click="tab = 'login'"
                            class="pb-3 text-sm font-extrabold border-b-2 transition cursor-pointer"
                            :class="tab === 'login' ? 'border-forest-900 dark:border-emerald-400 text-heading' : 'border-transparent text-muted'">
                        Masuk ke Akun
                    </button>
                    <button type="button" @click="tab = 'register'"
                            class="pb-3 text-sm font-extrabold border-b-2 transition cursor-pointer"
                            :class="tab === 'register' ? 'border-forest-900 dark:border-emerald-400 text-heading' : 'border-transparent text-muted'">
                        Daftar Akun Baru
                    </button>
                </div>

                <form x-show="tab === 'login'" x-cloak method="POST" action="{{ route('auth.login') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-body mb-1.5">Email</label>
                        <input type="email" name="email" x-model="loginEmail" required placeholder="nama@email.com" class="input-clean px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-body mb-1.5">Kata Sandi</label>
                        <input type="password" name="password" x-model="loginPassword" required placeholder="Masukkan kata sandi" class="input-clean px-3.5 py-2.5 text-sm">
                    </div>
                    <button type="submit" class="btn-primary w-full py-3 text-sm cursor-pointer">Masuk</button>

                    <div class="pt-4 border-t border-soft space-y-2">
                        <p class="text-[11px] font-semibold text-muted text-center">Login Cepat Akun Demo (Sandi: password123)</p>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="loginEmail = 'yohanes.ratu@email.com'; loginPassword = 'password123'"
                                    class="surface-subtle rounded-lg p-2 text-center hover:border-forest-700 transition cursor-pointer">
                                <span class="block text-xs font-bold text-heading">Pelanggan</span>
                                <span class="block text-[10px] text-muted">Yohanes</span>
                            </button>
                            <button type="button" @click="loginEmail = 'admin@flobamora.id'; loginPassword = 'password123'"
                                    class="surface-subtle rounded-lg p-2 text-center hover:border-forest-700 transition cursor-pointer">
                                <span class="block text-xs font-bold text-forest-800 dark:text-emerald-400">Admin</span>
                                <span class="block text-[10px] text-muted">Markus Yoseph</span>
                            </button>
                            <button type="button" @click="loginEmail = 'owner@flobamora.id'; loginPassword = 'password123'"
                                    class="surface-subtle rounded-lg p-2 text-center hover:border-amber-500 transition cursor-pointer">
                                <span class="block text-xs font-bold text-amber-600 dark:text-amber-400">Owner</span>
                                <span class="block text-[10px] text-muted">Rustam</span>
                            </button>
                        </div>
                    </div>
                </form>

                <form x-show="tab === 'register'" x-cloak method="POST" action="{{ route('auth.register') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Nama Lengkap</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Sesuai KTP" class="input-clean px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">No. WhatsApp</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="0812..." class="input-clean px-3 py-2.5 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com" class="input-clean px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Segmen</label>
                            <select name="segment" class="input-clean px-3 py-2.5 text-sm">
                                <option value="wisatawan">Wisatawan</option>
                                <option value="instansi">Instansi / Dinas</option>
                                <option value="mahasiswa">Mahasiswa &amp; Lokal</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Tanggal Lahir (Opsional)</label>
                            <input type="date" name="birth_date" value="{{ old('birth_date') }}" class="input-clean px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Kode Referral (Opsional)</label>
                            <input type="text" name="referral_code" value="{{ old('referral_code') }}" placeholder="FLB-YOHANES" class="input-clean px-3 py-2.5 text-sm font-mono uppercase">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Kata Sandi</label>
                            <input type="password" name="password" required minlength="8" placeholder="Min. 8 karakter" class="input-clean px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-body mb-1">Ulangi Sandi</label>
                            <input type="password" name="password_confirmation" required minlength="8" placeholder="Konfirmasi sandi" class="input-clean px-3 py-2.5 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="btn-primary w-full py-3 text-sm cursor-pointer">Daftar &amp; Aktifkan Akun</button>
                </form>
            </div>
        </div>
    </section>
@endsection
