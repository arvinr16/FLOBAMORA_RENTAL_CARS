@extends('layouts.admin')

@section('title', 'Armada & Ketersediaan — CRM Flobamora')
@section('page_title', 'Armada & Ketersediaan')
@section('page_subtitle', 'Kelola unit mobil, tarif, dan stok ketersediaan secara real-time.')

@section('content')
    <div class="space-y-6" x-data="{ showAdd: false }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs sm:text-sm text-muted">
                <strong class="text-heading">{{ $vehicles->sum('available_units') }}</strong> dari <strong class="text-heading">{{ $vehicles->sum('total_units') }}</strong> unit ready.
            </p>
            <button @click="showAdd = !showAdd" type="button" class="btn-primary px-4 py-2 text-xs cursor-pointer">
                <span x-text="showAdd ? 'Tutup Form' : '+ Tambah Armada'"></span>
            </button>
        </div>

        <div x-show="showAdd" x-cloak class="surface-card p-6">
            <h2 class="text-sm font-extrabold text-heading mb-4">Tambah Armada Baru</h2>
            <form method="POST" action="{{ route('admin.vehicles.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                @csrf
                <input type="text" name="name" required placeholder="Nama Armada (mis. Suzuki Ertiga)" class="input-clean px-3 py-2 text-sm">
                <input type="text" name="brand" required placeholder="Merek" class="input-clean px-3 py-2 text-sm">
                <input type="text" name="category" required placeholder="Kategori (MPV / City Car)" class="input-clean px-3 py-2 text-sm">
                <select name="segment_tag" class="input-clean px-3 py-2 text-sm">
                    <option value="semua">Semua Segmen</option>
                    <option value="wisatawan">Wisatawan</option>
                    <option value="instansi">Instansi</option>
                    <option value="mahasiswa">Mahasiswa</option>
                </select>
                <input type="text" name="transmission" required value="Matik / Manual" placeholder="Transmisi" class="input-clean px-3 py-2 text-sm">
                <div class="grid grid-cols-3 gap-2">
                    <input type="number" name="seats" required value="7" placeholder="Kursi" class="input-clean px-2.5 py-2 text-sm">
                    <input type="text" name="fuel_type" required value="Bensin" placeholder="BBM" class="input-clean px-2.5 py-2 text-sm">
                    <input type="number" name="year" required value="2024" placeholder="Thn" class="input-clean px-2.5 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="total_units" required value="3" placeholder="Total" class="input-clean px-3 py-2 text-sm">
                    <input type="number" name="available_units" required value="3" placeholder="Ready" class="input-clean px-3 py-2 text-sm">
                </div>
                <input type="number" name="daily_price" required value="350000" placeholder="Harian (Rp)" class="input-clean px-3 py-2 text-sm">
                <input type="number" name="driver_daily_fee" required value="150000" placeholder="Sopir/Hr (Rp)" class="input-clean px-3 py-2 text-sm">
                <input type="number" name="weekly_price" required value="2150000" placeholder="Mingguan (Rp)" class="input-clean px-3 py-2 text-sm">
                <input type="number" name="monthly_price" required value="7500000" placeholder="Bulanan (Rp)" class="input-clean px-3 py-2 text-sm">
                <input type="number" name="tour_package_price" required value="450000" placeholder="Tour (Rp)" class="input-clean px-3 py-2 text-sm">
                <input type="text" name="delivery_note" value="Gratis antar Sleman & Kota Jogja" class="input-clean px-3 py-2 text-sm sm:col-span-2">
                <input type="file" name="image_file" accept="image/*" class="input-clean p-1.5 text-xs">
                <textarea name="description" rows="2" required placeholder="Deskripsi singkat..." class="input-clean px-3 py-2 text-sm sm:col-span-2 lg:col-span-3"></textarea>
                <div class="sm:col-span-2 lg:col-span-3 flex items-center justify-between pt-2">
                    <div class="flex gap-4 text-xs text-body">
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="requires_driver" value="1"> Wajib Sopir</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_featured" value="1"> Tampil di Beranda</label>
                    </div>
                    <button type="submit" class="btn-primary px-5 py-2 text-xs cursor-pointer">Simpan Armada</button>
                </div>
            </form>
        </div>

        <div class="space-y-3">
            @foreach($vehicles as $v)
                <div class="surface-card p-4 sm:p-5">
                    <form method="POST" action="{{ route('admin.vehicles.update', $v) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-center">
                        @csrf
                        @method('PUT')
                        <div class="lg:col-span-4 flex items-center gap-3">
                            <img src="{{ $v->image_url }}" alt="{{ $v->name }}" class="w-16 h-12 object-cover rounded-lg shrink-0">
                            <div class="min-w-0 flex-1">
                                <input type="text" name="name" value="{{ $v->name }}" class="font-bold text-sm text-heading bg-transparent w-full outline-none">
                                <p class="text-[11px] text-muted">{{ $v->category }} • ★ {{ number_format($v->rating_avg, 1) }}</p>
                            </div>
                        </div>

                        <div class="lg:col-span-2">
                            <select name="segment_tag" class="input-clean px-2.5 py-1.5 text-xs">
                                <option value="semua" @selected($v->segment_tag === 'semua')>Semua</option>
                                <option value="wisatawan" @selected($v->segment_tag === 'wisatawan')>Wisatawan</option>
                                <option value="instansi" @selected($v->segment_tag === 'instansi')>Instansi</option>
                                <option value="mahasiswa" @selected($v->segment_tag === 'mahasiswa')>Mahasiswa</option>
                            </select>
                        </div>

                        <div class="lg:col-span-2 grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] text-muted">Ready</label>
                                <input type="number" name="available_units" value="{{ $v->available_units }}" min="0" class="input-clean px-2 py-1 text-xs font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] text-muted">Total</label>
                                <input type="number" name="total_units" value="{{ $v->total_units }}" min="1" class="input-clean px-2 py-1 text-xs">
                            </div>
                        </div>

                        <div class="lg:col-span-2 grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] text-muted">Harian</label>
                                <input type="number" name="daily_price" value="{{ $v->daily_price }}" class="input-clean px-2 py-1 text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-muted">Mingguan</label>
                                <input type="number" name="weekly_price" value="{{ $v->weekly_price }}" class="input-clean px-2 py-1 text-xs">
                            </div>
                            <input type="hidden" name="driver_daily_fee" value="{{ $v->driver_daily_fee }}">
                            <input type="hidden" name="is_active" value="1">
                        </div>

                        <div class="lg:col-span-2 flex items-center justify-end gap-2.5">
                            <label class="text-xs text-muted flex items-center gap-1">
                                <input type="checkbox" name="is_featured" value="1" @checked($v->is_featured)> Fav
                            </label>
                            <button type="submit" class="btn-primary px-3.5 py-1.5 text-xs cursor-pointer">Update</button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endsection
