# Rental Mobil Flobamora Jogja

Aplikasi web pemesanan dan pengelolaan pelanggan (e-CRM) untuk Rental Mobil Flobamora Jogja menggunakan Laravel 12, MySQL, Tailwind CSS, dan Alpine.js.

## Lokasi Usaha
Pucanganom RT.08/RW.27, Wedomartani, Kec. Ngemplak, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55584 (buka setiap hari 06.00 - 22.00 WIB).

## Fitur Utama
- Katalog armada dan ketersediaan unit real-time dengan filter segmen (Wisatawan, Instansi/Dinas, Mahasiswa) serta jenis layanan (harian, mingguan, bulanan, lepas kunci, sopir, tour Jogja).
- Pemesanan online dengan kalkulasi tarif otomatis, penawaran tambahan sopir/paket tour, kode promo, voucher loyalitas, cetak invoice, dan upload KTP/SIM terenkripsi AES-256.
- Akun pelanggan dengan program poin loyalitas (Bronze, Silver, Gold), penukaran poin (100 poin diskon Rp10.000 & 400 poin gratis sopir 1 hari), voucher ulang tahun, dan kode referral.
- Halaman testimoni terverifikasi (+25 poin) dan pusat pengaduan tiket keluhan (target respons 1x24 jam + eskalasi ke Owner).
- Panel Admin & Owner untuk kelola armada, verifikasi booking/dokumen, segmentasi pelanggan & kampanye win-back, tiket keluhan, promo, moderasi ulasan, serta export laporan CSV.
- Mode terang & gelap (dark mode) dan tampilan responsif mobile, tablet, serta desktop.

## Instalasi & Menjalankan Lokal
1. Buat database MySQL `flobamora_crm` dan sesuaikan kredensial di `.env`.
2. Jalankan migrasi & seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```
3. Build aset frontend:
   ```bash
   npm install
   npm run build
   ```
4. Jalankan server:
   ```bash
   php artisan serve
   ```
   Akses di `http://127.0.0.1:8000`.

## Akun Pengujian (Password: `password123`)
- Pelanggan (Gold): `yohanes.ratu@email.com`
- Pelanggan (Silver): `clarissa.wijaya@email.com`
- Pelanggan (Bronze): `daniel.rihi@email.com`
- Admin (Markus Yoseph): `admin@flobamora.id`
- Owner (Rustam): `owner@flobamora.id`

## Panduan Pengujian

### 1. Pengujian Manual (Browser)
Setelah menjalankan `php artisan serve`, buka `http://127.0.0.1:8000`:

1. **Halaman Publik & Dark Mode**
   - Cek halaman Beranda dan Armada (`/produk`), coba filter segmen (Wisatawan, Instansi, Mahasiswa) dan layanan.
   - Klik ikon bulan/matahari di navbar untuk mencoba mode gelap/terang, lalu coba perkecil layar browser untuk cek tampilan mobile.

2. **Alur Pelanggan (Login sebagai Yohanes)**
   - Buka `/masuk`, klik tombol cepat **Pelanggan (Yohanes)** lalu masuk.
   - **Booking**: Buka menu Armada, pilih unit, centang tambahan Sopir / Paket Tour, masukkan kode promo atau voucher, unggah foto KTP/SIM, lalu kirim booking dan coba tombol **Cetak Invoice**.
   - **Loyalitas**: Buka halaman `/akun`, pindah ke tab **Tukar Poin & Voucher**, lalu coba tukar `100 Poin` (langsung aktif) atau `400 Poin` (menunggu verifikasi admin).
   - **Ulasan & Pengaduan**: Buka `/testimoni` untuk memberi ulasan pada booking yang sudah selesai (+25 poin), lalu buka `/pengaduan` untuk membuat tiket baru atau mencoba tombol **Belum Puas - Eskalasi ke Owner** pada tiket `TKT-2026-041`.

3. **Alur Admin (Login sebagai Markus Yoseph)**
   - Keluar lalu masuk memakai tombol cepat **Admin (Markus Yoseph)**.
   - Buka menu **Pemesanan**, ubah status booking baru menjadi `Selesai` (stok unit otomatis kembali dan poin masuk ke pelanggan).
   - Buka menu **Promo & Poin** untuk menyetujui penukaran `400 Poin` (Gratis Sopir 1 Hari), serta menu **Pelanggan** untuk mencoba tombol **Kirim Win-Back** pada pelanggan lama.

4. **Alur Owner (Login sebagai Rustam)**
   - Keluar lalu masuk memakai tombol cepat **Owner (Rustam)**.
   - Buka menu **Tiket Keluhan** untuk memberikan **Keputusan Akhir Owner** pada tiket yang dieskalasi pelanggan, lalu cek menu **Laporan** dan coba tombol **Export CSV**.

### 2. Pengujian Otomatis (PHPUnit)
Untuk menjalankan seluruh skenario uji fitur secara otomatis:
```bash
php artisan test
```
Pengujian ini memakai SQLite in-memory sehingga tidak mengubah data pada database MySQL lokal.

# Link Website:
https://flobamora-rentalcars.freedev.app/