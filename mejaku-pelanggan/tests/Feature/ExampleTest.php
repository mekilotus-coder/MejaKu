<?php

use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('halaman pelanggan tampil tanpa tautan kasir di navbar', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Reservasi')
        ->assertSee('Cek Pesanan')
        ->assertDontSee('>Kasir<', false)
        ->assertDontSee('/login', false);
});

test('rute kasir dan admin tidak tersedia di proyek pelanggan', function () {
    $this->get('/login')->assertNotFound();
    $this->get('/admin')->assertNotFound();
});

test('foto menu unggahan kasir mengarah ke url kasir jika belum ada di proyek pelanggan', function () {
    config()->set('resto.kasir_url', 'http://localhost:8000');

    $menu = new Menu([
        'nama' => 'Sate Ayam',
        'kategori' => 'makanan',
        'harga' => 30000,
        'gambar' => 'uploads/menu/contoh-sate.jpg',
    ]);

    expect($menu->gambar_url)->toBe('http://localhost:8000/uploads/menu/contoh-sate.jpg');
});
