# MejaKu Pelanggan - Reservasi & Makan di Tempat

Proyek khusus halaman **Pelanggan** (daftar menu, keranjang, reservasi meja, cek status pesanan, serta **Makan di Tempat** via scan QR meja). Terpisah dari proyek Kasir/Admin (`mejaku`).

## Pemasangan & Menjalankan

1. Pastikan database MySQL `mejaku` sudah dimigrasi dari proyek Kasir (`mejaku`) dan terhubung di `.env`:
   - `DB_CONNECTION=mysql`
   - `DB_DATABASE=mejaku`
   - `APP_URL=http://localhost:8001`
   - `KASIR_URL=http://localhost:8000`
2. Jalankan dari folder `mejaku-pelanggan`:

        php artisan key:generate
        php artisan optimize:clear
        php artisan serve --port=8001

## Akses

- Halaman Pelanggan (Reservasi & Menu): `http://localhost:8001`
- Cek Pesanan: `http://localhost:8001/cek`
- Makan di Tempat (via QR meja): `http://localhost:8001/meja/{kode_qr}`

## Pengaturan

Alamat, telepon, dan jam buka diubah di `.env` (`RESTO_*`), sedangkan URL proyek kasir (untuk memuat foto menu unggahan kasir) diatur lewat `KASIR_URL`.
