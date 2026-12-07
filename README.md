php# MejaKu - Panduan Pemasangan

## Pemasangan

1.  Salin seluruh isi folder `mejaku` ini ke folder proyek Laravel Anda, pilih "timpa/replace".
    Pastikan file tersembunyi `.env` ikut tersalin.
2.  Nyalakan MySQL (XAMPP/Laragon).
3.  Jalankan dari folder proyek:

        php artisan optimize:clear
        php artisan migrate:fresh --seed
        php artisan serve

## Akses

- Pelanggan : http://localhost:8000
- Kasir : http://localhost:8000/login
- Username : admin
- Password : mejaku123 (segera ganti lewat menu "Ganti username & kata sandi")

## Alur

1. Pelanggan pilih menu, isi form (Reservasi atau Makan di Tempat), pilih meja, dapat kode booking.
2. Kasir membuka pesanan lalu klik Terima atau Tolak.
   - Makan di Tempat yang diterima: meja langsung Penuh.
   - Reservasi: klik "Tamu Sudah Datang" saat tamu tiba. Jika telat lebih dari 15 menit muncul tanda, lalu bisa dibatalkan.
3. Setelah makan: pilih Tunai/QRIS, klik "Tandai Lunas".
4. Klik "Kosongkan Meja" atau "Selesaikan Pesanan".

## Pengaturan

Alamat, telepon, dan jam buka diubah di `.env` (`RESTO_*`). Aturan lain ada di `config/resto.php`.
Untuk online: set `APP_ENV=production`, `APP_DEBUG=false`, dan ganti password admin.
