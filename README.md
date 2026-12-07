# MejaKu Kasir - Panduan Pemasangan

Proyek khusus **Kasir / Admin** (`mejaku`). Halaman **Pelanggan & Makan di Tempat** telah dipisahkan ke proyek terpisah di folder `mejaku-pelanggan`.

## Pemasangan

1.  Nyalakan MySQL (XAMPP/Laragon) dan pastikan database `mejaku` tersedia.
2.  Pastikan pengaturan di `.env` sesuai (termasuk `PELANGGAN_URL=http://localhost:8001` untuk tautan barcode meja & tombol "Lihat halaman pelanggan").
3.  Jalankan dari folder proyek `mejaku`:

        php artisan optimize:clear
        php artisan migrate:fresh --seed
        php artisan serve --port=8000

4.  Jalankan proyek pelanggan di terminal terpisah dari folder `mejaku-pelanggan`:

        php artisan serve --port=8001

## Akses

- Kasir : http://localhost:8000/login
- Pelanggan (`mejaku-pelanggan`) : http://localhost:8001
- Username : admin
- Password : mejaku123 (segera ganti lewat menu "Ganti username & kata sandi")

## Alur

1. Pelanggan pilih menu di aplikasi `mejaku-pelanggan` (Reservasi atau Makan di Tempat via QR meja), lalu mendapat kode booking.
2. Kasir membuka pesanan di aplikasi `mejaku` lalu klik Terima atau Tolak.
   - Makan di Tempat yang diterima: meja langsung Penuh.
   - Reservasi: klik "Tamu Sudah Datang" saat tamu tiba. Jika telat lebih dari 15 menit muncul tanda, lalu bisa dibatalkan.
3. Setelah makan: pilih Tunai/QRIS, klik "Tandai Lunas".
4. Klik "Kosongkan Meja" atau "Selesaikan Pesanan".

## Pengaturan

Alamat, telepon, dan jam buka diubah di `.env` (`RESTO_*`). Aturan lain ada di `config/resto.php`.
Untuk online: set `APP_ENV=production`, `APP_DEBUG=false`, `PELANGGAN_URL` ke domain pelanggan, dan ganti password admin.
