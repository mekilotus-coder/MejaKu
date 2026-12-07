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

test('scan barcode meja langsung menampilkan menu beserta form nama dan nomor whatsapp opsional tanpa jumlah tamu', function () {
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
        ->assertSee('Nomor WhatsApp')
        ->assertSee('(opsional)')
        ->assertSee('name="nama"', false)
        ->assertSee('name="no_wa"', false)
        ->assertSee('name="catatan"', false)
        ->assertSee('name="items['.$menu->id.']"', false)
        ->assertDontSee('name="jumlah_tamu"', false)
        ->assertDontSee('id="badge-keranjang"', false);
});

test('tautan lama ?meja=A1 diarahkan ke halaman makan di tempat terpisah', function () {
    $meja = Meja::create(['nomor' => 'A1', 'kapasitas' => 2]);

    $this->get('/?meja=A1')
        ->assertRedirect(route('makan-ditempat.tampil', $meja->kode_qr));
});

test('pelanggan dapat mengirim pesanan makan di tempat tanpa nomor whatsapp dan tanpa jumlah tamu', function () {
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
        'no_wa' => '',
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
        ->and($pesanan->no_wa)->toBeNull()
        ->and($pesanan->jumlah_tamu)->toBeNull()
        ->and($pesanan->total)->toBe((2 * 35000) + (3 * 8000))
        ->and($pesanan->items)->toHaveCount(2);

    $res->assertRedirect(route('pesanan.status', $pesanan));

    $this->get(route('pesanan.status', $pesanan))
        ->assertOk()
        ->assertSee('C1')
        ->assertDontSee(' tamu)');
});

test('pelanggan dapat mengirim pesanan makan di tempat dengan nomor whatsapp opsional yang valid dan ditolak jika format salah', function () {
    Carbon::setTestNow(today()->setTime(13, 0));

    $meja = Meja::create(['nomor' => 'C2', 'kapasitas' => 4, 'lokasi' => 'Indoor']);
    $menu = Menu::create(['nama' => 'Bakmi', 'kategori' => 'makanan', 'harga' => 25000, 'tersedia' => true]);

    $this->get(route('makan-ditempat.tampil', $meja->kode_qr))->assertOk();
    $token = session("token_makan_ditempat.{$meja->id}");

    $this->post(route('makan-ditempat.simpan', $meja->kode_qr), [
        'token' => $token,
        'nama' => 'Budi Santoso',
        'no_wa' => '08123',
        'items' => [$menu->id => 1],
        'setuju' => '1',
    ])->assertSessionHasErrors('no_wa');

    $this->post(route('makan-ditempat.simpan', $meja->kode_qr), [
        'token' => $token,
        'nama' => 'Budi Santoso',
        'no_wa' => '6281234567890',
        'items' => [$menu->id => 1],
        'setuju' => '1',
    ])->assertRedirect();

    $pesanan = Pesanan::first();
    expect($pesanan)->not->toBeNull()
        ->and($pesanan->no_wa)->toBe('081234567890')
        ->and($pesanan->jumlah_tamu)->toBeNull();
});

test('pesanan makan di tempat ditolak jika meja sudah penuh', function () {
    Carbon::setTestNow(today()->setTime(13, 0));

    $meja = Meja::create(['nomor' => 'A1', 'kapasitas' => 2, 'status' => 'penuh']);
    $menu = Menu::create(['nama' => 'Dimsum', 'kategori' => 'makanan', 'harga' => 20000, 'tersedia' => true]);

    $this->get(route('makan-ditempat.tampil', $meja->kode_qr));
    $token = session("token_makan_ditempat.{$meja->id}");

    $this->post(route('makan-ditempat.simpan', $meja->kode_qr), [
        'token' => $token,
        'nama' => 'Sari Dewi',
        'no_wa' => '',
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
        'username' => 'kasir',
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
        'username' => 'kasir',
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
        'no_wa' => '',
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
        ->assertSee('2x Es Kopi Susu')
        ->assertSee('Catatan: Es sedikit')
        ->assertDontSee(' tamu');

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
        ->assertSee('Es sedikit')
        ->assertSee('Es Kopi Susu')
        ->assertDontSee('Kirim kabar');

    // Kasir menerima pesanan dan meja otomatis ditandai penuh
    $this->actingAs($admin)
        ->post(route('admin.pesanan.terima', $pesanan))
        ->assertRedirect();

    expect($pesanan->fresh()->status)->toBe('diterima')
        ->and($pesanan->fresh()->duduk_pada)->not->toBeNull()
        ->and($meja->fresh()->status)->toBe('penuh');
});
