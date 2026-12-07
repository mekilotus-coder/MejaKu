<?php

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use App\Support\QrCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(function () {
    Carbon::setTestNow();
});

test('setiap meja otomatis memiliki kode barcode yang berbeda beda dan qr svg unik', function () {
    $mejaA = Meja::create(['nomor' => 'A1', 'kapasitas' => 2, 'lokasi' => 'Dalam']);
    $mejaB = Meja::create(['nomor' => 'A2', 'kapasitas' => 4, 'lokasi' => 'Teras']);

    expect($mejaA->kode_qr)->toStartWith('MJK-')
        ->and($mejaB->kode_qr)->toStartWith('MJK-')
        ->and($mejaA->kode_qr)->not->toBe($mejaB->kode_qr)
        ->and($mejaA->svgQr())->toContain('<svg')
        ->and($mejaA->svgQr())->not->toBe($mejaB->svgQr());

    // Verifikasi QR generator bekerja untuk URL panjang hingga versi yang lebih besar
    $svgPanjang = QrCode::svg('https://contoh-domain-restoran.example.com/meja/'.$mejaA->kode_qr.'?ref=meja_vip_lantai_2');
    expect($svgPanjang)->toContain('<svg')->toContain('<path');
});

test('scan barcode meja langsung menampilkan menu beserta form nama, nomor whatsapp, dan jumlah tamu', function () {
    $meja = Meja::create(['nomor' => 'B1', 'kapasitas' => 4, 'lokasi' => 'Teras']);
    $menu = Menu::create([
        'nama' => 'Nasi Goreng Spesial',
        'kategori' => 'makanan',
        'harga' => 28000,
        'deskripsi' => 'Nasi goreng dengan telur',
        'tersedia' => true,
    ]);

    $res = $this->get(route('makan-ditempat.tampil', $meja->kode_qr));

    $res->assertOk()
        ->assertSee('Meja B1')
        ->assertSee($meja->kode_qr)
        ->assertSee('Nasi Goreng Spesial')
        ->assertSee('Keranjang Pesanan')
        ->assertSee('Contoh: tidak pedas, es sedikit')
        ->assertSee('name="nama"', false)
        ->assertSee('name="no_wa"', false)
        ->assertSee('name="jumlah_tamu"', false)
        ->assertSee('name="catatan"', false)
        ->assertSee('name="items['.$menu->id.']"', false)
        ->assertDontSee('id="badge-keranjang"', false);
});

test('tautan lama ?meja=A1 diarahkan ke halaman makan di tempat terpisah', function () {
    $meja = Meja::create(['nomor' => 'A1', 'kapasitas' => 2]);

    $this->get('/?meja=A1')
        ->assertRedirect(route('makan-ditempat.tampil', $meja->kode_qr));
});

test('pelanggan dapat mengirim pesanan makan di tempat langsung setelah scan barcode meja', function () {
    Carbon::setTestNow(today()->setTime(13, 0));

    $meja = Meja::create(['nomor' => 'C1', 'kapasitas' => 6, 'lokasi' => 'VIP']);
    $nasi = Menu::create([
        'nama' => 'Ayam Bakar',
        'kategori' => 'makanan',
        'harga' => 35000,
        'tersedia' => true,
    ]);
    $teh = Menu::create([
        'nama' => 'Es Teh Manis',
        'kategori' => 'minuman',
        'harga' => 8000,
        'tersedia' => true,
    ]);

    $this->get(route('makan-ditempat.tampil', $meja->kode_qr))->assertOk();
    $token = session("token_makan_ditempat.{$meja->id}");

    $res = $this->post(route('makan-ditempat.simpan', $meja->kode_qr), [
        'token' => $token,
        'nama' => 'Budi Santoso',
        'no_wa' => '6281234567890',
        'jumlah_tamu' => 4,
        'items' => [
            $nasi->id => 2,
            $teh->id => 3,
        ],
        'catatan' => 'Sambal dipisah',
        'setuju' => '1',
    ]);

    $pesanan = Pesanan::first();

    expect($pesanan)->not->toBeNull()
        ->and($pesanan->tipe)->toBe('di_tempat')
        ->and($pesanan->meja_id)->toBe($meja->id)
        ->and($pesanan->nama)->toBe('Budi Santoso')
        ->and($pesanan->no_wa)->toBe('081234567890')
        ->and($pesanan->jumlah_tamu)->toBe(4)
        ->and($pesanan->total)->toBe((2 * 35000) + (3 * 8000))
        ->and($pesanan->items)->toHaveCount(2);

    $res->assertRedirect(route('pesanan.status', $pesanan));
});

test('pesanan makan di tempat ditolak jika jumlah tamu melebihi kapasitas atau meja sudah penuh', function () {
    Carbon::setTestNow(today()->setTime(13, 0));

    $meja = Meja::create(['nomor' => 'A1', 'kapasitas' => 2, 'status' => 'tersedia']);
    $menu = Menu::create(['nama' => 'Dimsum', 'kategori' => 'makanan', 'harga' => 20000, 'tersedia' => true]);

    $this->get(route('makan-ditempat.tampil', $meja->kode_qr));
    $token = session("token_makan_ditempat.{$meja->id}");

    $this->post(route('makan-ditempat.simpan', $meja->kode_qr), [
        'token' => $token,
        'nama' => 'Sari Dewi',
        'no_wa' => '081234567890',
        'jumlah_tamu' => 5,
        'items' => [$menu->id => 1],
        'setuju' => '1',
    ])->assertSessionHasErrors('jumlah_tamu');

    $meja->update(['status' => 'penuh']);

    $this->post(route('makan-ditempat.simpan', $meja->kode_qr), [
        'token' => $token,
        'nama' => 'Sari Dewi',
        'no_wa' => '081234567890',
        'jumlah_tamu' => 2,
        'items' => [$menu->id => 1],
        'setuju' => '1',
    ])->assertSessionHasErrors('meja');

    expect(Pesanan::count())->toBe(0);
});

test('formulir reservasi terpisah dari makan di tempat dan selalu membuat pesanan reservasi', function () {
    Carbon::setTestNow(today()->setTime(11, 0));

    $meja = Meja::create(['nomor' => 'A3', 'kapasitas' => 4]);
    $menu = Menu::create(['nama' => 'Mie Goreng', 'kategori' => 'makanan', 'harga' => 22000, 'tersedia' => true]);

    $this->post(route('keranjang.tambah', $menu), ['qty' => 2])->assertRedirect();

    $this->get(route('pesanan.form'))
        ->assertOk()
        ->assertSee('Reservasi Meja')
        ->assertDontSee('id="tipe-di_tempat"', false);

    $token = session('token_pesanan');
    $besok = today()->addDay()->toDateString();

    $this->post(route('pesanan.simpan'), [
        'token' => $token,
        'tipe' => 'di_tempat', // mencoba mengirim tipe lama harus tetap dipaksa reservasi
        'nama' => 'Andi Wijaya',
        'no_wa' => '081298765432',
        'tanggal' => $besok,
        'jam' => '14:00',
        'meja_id' => $meja->id,
        'jumlah_tamu' => 2,
        'setuju' => '1',
    ])->assertRedirect();

    $pesanan = Pesanan::first();
    expect($pesanan)->not->toBeNull()
        ->and($pesanan->tipe)->toBe('reservasi');
});

test('admin dapat melihat, mencetak, mengunduh, dan mereset barcode meja', function () {
    $admin = User::create([
        'name' => 'Kasir',
        'email' => 'kasir@mejaku.test',
        'password' => bcrypt('rahasia123'),
    ]);
    $meja = Meja::create(['nomor' => 'D1', 'kapasitas' => 4, 'lokasi' => 'Indoor']);
    $kodeAwal = $meja->kode_qr;

    $this->actingAs($admin)
        ->get(route('admin.meja.index'))
        ->assertOk()
        ->assertSee($kodeAwal);

    $this->actingAs($admin)
        ->get(route('admin.meja.barcode', $meja))
        ->assertOk()
        ->assertSee('Meja D1')
        ->assertSee('<svg', false);

    $this->actingAs($admin)
        ->get(route('admin.meja.cetak-semua'))
        ->assertOk()
        ->assertSee('Meja D1')
        ->assertSee($kodeAwal);

    $this->actingAs($admin)
        ->get(route('admin.meja.unduh-barcode', $meja))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml; charset=utf-8');

    $this->actingAs($admin)
        ->post(route('admin.meja.reset-qr', $meja))
        ->assertRedirect();

    $meja->refresh();
    expect($meja->kode_qr)->not->toBe($kodeAwal);
});

test('pesanan dari form scan barcode langsung masuk ke halaman dashboard dan daftar pesanan admin kasir', function () {
    Carbon::setTestNow(today()->setTime(14, 0));

    $admin = User::create([
        'name' => 'Kasir',
        'email' => 'kasir@mejaku.test',
        'password' => bcrypt('rahasia123'),
    ]);
    $meja = Meja::create(['nomor' => 'B2', 'kapasitas' => 4, 'lokasi' => 'Teras']);
    $menu = Menu::create([
        'nama' => 'Es Kopi Susu',
        'kategori' => 'minuman',
        'harga' => 18000,
        'tersedia' => true,
    ]);

    $this->get(route('makan-ditempat.tampil', $meja->kode_qr))->assertOk();
    $token = session("token_makan_ditempat.{$meja->id}");

    $this->post(route('makan-ditempat.simpan', $meja->kode_qr), [
        'token' => $token,
        'nama' => 'Rina Kartika',
        'no_wa' => '081234500099',
        'jumlah_tamu' => 3,
        'items' => [$menu->id => 2],
        'catatan' => 'Es sedikit',
        'setuju' => '1',
    ])->assertRedirect();

    $pesanan = Pesanan::first();

    // Masuk ke Dashboard Admin Kasir
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Pesanan Makan di Tempat (Scan Barcode)')
        ->assertSee($pesanan->kode)
        ->assertSee('Rina Kartika')
        ->assertSee('081234500099')
        ->assertSee('2x Es Kopi Susu')
        ->assertSee('Catatan: Es sedikit')
        ->assertSee('3 tamu');

    // Masuk ke Daftar Pesanan & Detail Pesanan Admin Kasir
    $this->actingAs($admin)
        ->get(route('admin.pesanan.index'))
        ->assertOk()
        ->assertSee($pesanan->kode)
        ->assertSee('Rina Kartika');

    $this->actingAs($admin)
        ->get(route('admin.pesanan.detail', $pesanan))
        ->assertOk()
        ->assertSee('Rina Kartika')
        ->assertSee('081234500099')
        ->assertSee('Es sedikit')
        ->assertSee('Es Kopi Susu');

    // Kasir menerima pesanan dan meja otomatis ditandai penuh
    $this->actingAs($admin)
        ->post(route('admin.pesanan.terima', $pesanan))
        ->assertRedirect();

    expect($pesanan->fresh()->status)->toBe('diterima')
        ->and($pesanan->fresh()->duduk_pada)->not->toBeNull()
        ->and($meja->fresh()->status)->toBe('penuh');
});

test('tautan qr meja tidak memakai localhost ketika url khusus atau ip lokal tersedia', function () {
    $meja = Meja::create(['nomor' => 'E1', 'kapasitas' => 4]);

    // Override via config/env
    config(['resto.qr_base_url' => 'http://192.168.1.50:8000']);
    expect($meja->tautanQr())->toBe('http://192.168.1.50:8000/meja/'.$meja->kode_qr);

    // Override via admin session endpoint
    config(['resto.qr_base_url' => null]);
    $admin = User::create([
        'name' => 'Kasir',
        'email' => 'kasir2@mejaku.test',
        'password' => bcrypt('rahasia123'),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.meja.base-url'), ['base_url' => 'http://10.34.77.49:8000'])
        ->assertRedirect();

    expect($meja->tautanQr())->toBe('http://10.34.77.49:8000/meja/'.$meja->kode_qr);

    // Reset ke deteksi otomatis (tidak lagi memakai localhost jika IP LAN terdeteksi)
    $this->actingAs($admin)
        ->post(route('admin.meja.base-url'), ['reset' => '1'])
        ->assertRedirect();

    if (Meja::ipLokal() !== null) {
        expect($meja->tautanQr())->not->toContain('localhost')
            ->and($meja->tautanQr())->toContain(Meja::ipLokal());
    }
});
