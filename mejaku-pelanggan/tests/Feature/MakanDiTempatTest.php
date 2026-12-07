<?php

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(function () {
    Carbon::setTestNow();
});

test('setiap meja otomatis memiliki kode barcode yang berbeda beda', function () {
    $mejaA = Meja::create(['nomor' => 'A1', 'kapasitas' => 2, 'lokasi' => 'Dalam']);
    $mejaB = Meja::create(['nomor' => 'A2', 'kapasitas' => 4, 'lokasi' => 'Teras']);

    expect($mejaA->kode_qr)->toStartWith('MJK-')
        ->and($mejaB->kode_qr)->toStartWith('MJK-')
        ->and($mejaA->kode_qr)->not->toBe($mejaB->kode_qr)
        ->and($mejaA->tautanQr())->toBe(route('makan-ditempat.tampil', $mejaA->kode_qr));
});

test('scan barcode meja langsung menampilkan menu beserta form nama dan nomor whatsapp opsional tanpa jumlah tamu dan tanpa menu kasir', function () {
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
        ->assertDontSee('id="badge-keranjang"', false)
        ->assertDontSee('>Kasir<', false);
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

test('status meja makan di tempat sinkron dengan status meja kasir meski ada reservasi menunggu konfirmasi', function () {
    Carbon::setTestNow(today()->setTime(18, 30));

    $meja = Meja::create(['nomor' => 'A3', 'kapasitas' => 4, 'status' => 'tersedia']);
    $menu = Menu::create(['nama' => 'Nasi Goreng', 'kategori' => 'makanan', 'harga' => 25000, 'tersedia' => true]);

    // Ada reservasi yang masih menunggu konfirmasi 90 menit lagi, namun kasir masih menandai meja tersedia
    Pesanan::create([
        'kode' => Pesanan::buatKode(),
        'tipe' => 'reservasi',
        'nama' => 'Tamu Reservasi',
        'no_wa' => '081234567890',
        'meja_id' => $meja->id,
        'waktu' => now()->addMinutes(90),
        'jumlah_tamu' => 2,
        'total' => 25000,
        'status' => 'menunggu',
        'pembayaran' => 'belum_dibayar',
    ]);

    $this->get(route('makan-ditempat.tampil', $meja->kode_qr))
        ->assertOk()
        ->assertSee('Tersedia')
        ->assertDontSee('sedang terisi');

    $token = session("token_makan_ditempat.{$meja->id}");

    $this->post(route('makan-ditempat.simpan', $meja->kode_qr), [
        'token' => $token,
        'nama' => 'Tamu Walk In',
        'no_wa' => '',
        'items' => [$menu->id => 1],
        'setuju' => '1',
    ])->assertRedirect();

    expect(Pesanan::where('tipe', 'di_tempat')->count())->toBe(1);

    // Setelah kasir menandai meja penuh, halaman scan barcode langsung sinkron menampilkan sedang terisi
    $meja->update(['status' => 'penuh']);

    $this->get(route('makan-ditempat.tampil', $meja->kode_qr))
        ->assertOk()
        ->assertSee('Sedang Terisi')
        ->assertSee('Meja A3 sedang terisi.');
});

test('meja yang ditandai penuh di kasir atau sedang dipesan via barcode tampil penuh dan ditolak di halaman reservasi', function () {
    Carbon::setTestNow(today()->setTime(12, 0));

    $mejaPenuh = Meja::create(['nomor' => 'A1', 'kapasitas' => 4, 'status' => 'penuh']);
    $mejaBarcode = Meja::create(['nomor' => 'A2', 'kapasitas' => 4, 'status' => 'tersedia']);
    $mejaKosong = Meja::create(['nomor' => 'A3', 'kapasitas' => 4, 'status' => 'tersedia']);
    $menu = Menu::create(['nama' => 'Ayam Bakar', 'kategori' => 'makanan', 'harga' => 28000, 'tersedia' => true]);

    // Pesanan makan di tempat via barcode masuk (meski status masih menunggu maupun sesudah diterima)
    Pesanan::create([
        'kode' => Pesanan::buatKode(),
        'tipe' => 'di_tempat',
        'nama' => 'Tamu Barcode',
        'no_wa' => null,
        'meja_id' => $mejaBarcode->id,
        'waktu' => now(),
        'jumlah_tamu' => null,
        'total' => 28000,
        'status' => 'menunggu',
        'pembayaran' => 'belum_dibayar',
    ]);

    $this->post(route('keranjang.tambah', $menu), ['qty' => 1])->assertRedirect();

    $form = $this->get(route('pesanan.form'))->assertOk();
    $form->assertSee('id="meja-'.$mejaPenuh->id.'" value="'.$mejaPenuh->id.'" data-kapasitas="4" data-penuh="1"', false)
        ->assertSee('id="meja-'.$mejaBarcode->id.'" value="'.$mejaBarcode->id.'" data-kapasitas="4" data-penuh="1"', false)
        ->assertSee('id="meja-'.$mejaKosong->id.'" value="'.$mejaKosong->id.'" data-kapasitas="4" data-penuh="0"', false);

    $besok = today()->addDay()->toDateString();

    $this->getJson(route('meja.tersedia', ['tanggal' => $besok, 'jam' => '13:00']))
        ->assertOk()
        ->assertJsonFragment(['id' => $mejaPenuh->id, 'kosong' => false])
        ->assertJsonFragment(['id' => $mejaBarcode->id, 'kosong' => false])
        ->assertJsonFragment(['id' => $mejaKosong->id, 'kosong' => true]);

    $token = session('token_pesanan');

    $this->post(route('pesanan.simpan'), [
        'token' => $token,
        'nama' => 'Budi Santoso',
        'no_wa' => '081234567890',
        'tanggal' => $besok,
        'jam' => '13:00',
        'meja_id' => $mejaPenuh->id,
        'jumlah_tamu' => 2,
        'setuju' => '1',
    ])->assertSessionHasErrors('meja_id');

    $this->post(route('pesanan.simpan'), [
        'token' => $token,
        'nama' => 'Budi Santoso',
        'no_wa' => '081234567890',
        'tanggal' => $besok,
        'jam' => '13:00',
        'meja_id' => $mejaBarcode->id,
        'jumlah_tamu' => 2,
        'setuju' => '1',
    ])->assertSessionHasErrors('meja_id');

    expect(Pesanan::where('tipe', 'reservasi')->count())->toBe(0);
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
