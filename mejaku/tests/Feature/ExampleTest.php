<?php

test('halaman utama kasir mengarahkan ke login', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('rute pelanggan dan makan di tempat tidak tersedia di proyek kasir', function () {
    $this->get('/keranjang')->assertNotFound();
    $this->get('/cek')->assertNotFound();
    $this->get('/meja/MJK-12345678')->assertNotFound();
});
