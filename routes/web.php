<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MakanDiTempatController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PesananController;
use Illuminate\Support\Facades\Route;

/* Pelanggan - Reservasi (tanpa login) */
Route::get('/', [MenuController::class, 'index'])->name('home');

/* Pelanggan - Makan di Tempat via scan barcode/QR meja */
Route::controller(MakanDiTempatController::class)->prefix('meja')->name('makan-ditempat.')->group(function () {
    Route::get('{meja:kode_qr}', 'tampil')->name('tampil');
    Route::post('{meja:kode_qr}', 'simpan')->name('simpan')->middleware('throttle:10,1,dinein')->block(10, 10);
});

Route::controller(KeranjangController::class)->prefix('keranjang')->name('keranjang.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('{menu}', 'tambah')->name('tambah')->block(5, 5);
    Route::patch('{menuId}', 'ubah')->whereNumber('menuId')->name('ubah')->block(5, 5);
    Route::delete('{menuId}', 'hapus')->whereNumber('menuId')->name('hapus')->block(5, 5);
});

Route::controller(PesananController::class)->group(function () {
    Route::get('pesan', 'form')->name('pesanan.form');
    Route::post('pesan', 'simpan')->name('pesanan.simpan')->middleware('throttle:10,1,simpan')->block(10, 10);
    Route::get('meja-tersedia', 'mejaTersedia')->name('meja.tersedia')->middleware('throttle:60,1,meja');
    Route::get('cek', 'formCek')->name('cek.form');
    Route::post('cek', 'cek')->name('cek')->middleware('throttle:15,1,cek');
    Route::get('pesanan/{pesanan}', 'status')->name('pesanan.status')->middleware('throttle:60,1,status');
    Route::post('pesanan/{pesanan}/bukti', 'unggahBukti')->name('pesanan.bukti')->middleware('throttle:10,1,bukti');
    Route::post('pesanan/{pesanan}/batal', 'batal')->name('pesanan.batal');
});

/* Kasir / Admin */
Route::middleware('guest')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'form'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1,login');
});

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('cek-baru', [Admin\DashboardController::class, 'cekBaru'])->name('admin.cek-baru');

    Route::name('admin.')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('kata-sandi', [Admin\AuthController::class, 'formSandi'])->name('sandi');
        Route::put('kata-sandi', [Admin\AuthController::class, 'ubahSandi'])->name('sandi.ubah');

        Route::controller(Admin\PesananController::class)->prefix('pesanan')->name('pesanan.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{pesanan}', 'detail')->name('detail');
            Route::get('{pesanan}/bukti', 'bukti')->name('bukti');
            Route::get('{pesanan}/struk', 'struk')->name('struk');
            Route::post('{pesanan}/terima', 'terima')->name('terima');
            Route::post('{pesanan}/tolak', 'tolak')->name('tolak');
            Route::post('{pesanan}/datang', 'datang')->name('datang');
            Route::post('{pesanan}/lunas', 'lunas')->name('lunas');
            Route::post('{pesanan}/selesai', 'selesai')->name('selesai');
            Route::post('{pesanan}/batalkan', 'batalkan')->name('batalkan');
        });

        Route::resource('menu', Admin\MenuController::class)->except('show');
        Route::post('menu/{menu}/toggle', [Admin\MenuController::class, 'toggle'])->name('menu.toggle');

        Route::get('meja/barcode', [Admin\MejaController::class, 'cetakSemua'])->name('meja.cetak-semua');
        Route::post('meja/base-url', [Admin\MejaController::class, 'aturBaseUrl'])->name('meja.base-url');
        Route::resource('meja', Admin\MejaController::class)->except('show')->parameters(['meja' => 'meja']);
        Route::get('meja/{meja}/barcode', [Admin\MejaController::class, 'barcode'])->name('meja.barcode');
        Route::get('meja/{meja}/barcode/unduh', [Admin\MejaController::class, 'unduhBarcode'])->name('meja.unduh-barcode');
        Route::post('meja/{meja}/reset-qr', [Admin\MejaController::class, 'resetQr'])->name('meja.reset-qr');
        Route::post('meja/{meja}/kosongkan', [Admin\MejaController::class, 'kosongkan'])->name('meja.kosongkan');
        Route::post('meja/{meja}/penuhkan', [Admin\MejaController::class, 'penuhkan'])->name('meja.penuhkan');

        Route::get('penjualan', [Admin\PenjualanController::class, 'index'])->name('penjualan');
        Route::get('penjualan/ekspor', [Admin\PenjualanController::class, 'ekspor'])->name('penjualan.ekspor');
    });
});
