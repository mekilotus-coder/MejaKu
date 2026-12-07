<?php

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
