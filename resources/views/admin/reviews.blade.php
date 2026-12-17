@extends('layouts.admin')

@section('title', 'Ulasan Pelanggan — CRM Flobamora')
@section('page_title', 'Rating & Ulasan')
@section('page_subtitle', 'Balas testimoni pelanggan dan atur tampilan di halaman Beranda.')

@section('content')
    <div class="space-y-4">
        @forelse($reviews as $rev)
            <div class="surface-card p-5 space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-amber-500 text-xs">{{ str_repeat('★', $rev->rating) }}</span>
                        <span class="text-sm font-bold text-heading">{{ $rev->user?->name }}</span>
                        <span class="text-xs text-muted">• {{ $rev->vehicle?->name }}</span>
                    </div>
                    <span class="text-xs text-muted">{{ $rev->created_at->translatedFormat('d M Y') }}</span>
                </div>
                <p class="text-sm text-body">"{{ $rev->comment }}"</p>

                <form method="POST" action="{{ route('admin.reviews.update', $rev) }}" class="flex flex-col sm:flex-row gap-2.5 pt-3 border-t border-soft items-center">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="admin_reply" value="{{ $rev->admin_reply }}" placeholder="Balas ulasan..." class="input-clean px-3 py-2 text-xs flex-1">
                    <div class="flex items-center gap-3 text-xs text-muted shrink-0">
                        <label class="inline-flex items-center gap-1"><input type="checkbox" name="show_on_home" value="1" @checked($rev->show_on_home)> Beranda</label>
                        <label class="inline-flex items-center gap-1"><input type="checkbox" name="is_approved" value="1" @checked($rev->is_approved)> Tampil</label>
                        <button type="submit" class="btn-primary px-3.5 py-2 text-xs cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        @empty
            <div class="surface-card p-10 text-center text-sm text-muted">Belum ada ulasan.</div>
        @endforelse

        {{ $reviews->links() }}
    </div>
@endsection
