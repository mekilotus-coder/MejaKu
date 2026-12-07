<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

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
