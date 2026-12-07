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

test('setiap meja otomatis memiliki kode barcode yang berbeda beda dan mengarah ke url pelanggan', function () {
    config()->set('resto.pelanggan_url', 'http://localhost:8001');

    $mejaA = Meja::create(['nomor' => 'A1', 'kapasitas' => 2, 'lokasi' => 'Dalam']);
    $mejaB = Meja::create(['nomor' => 'A2', 'kapasitas' => 4, 'lokasi' => 'Teras']);

    expect($mejaA->kode_qr)->toStartWith('MJK-')
        ->and($mejaB->kode_qr)->toStartWith('MJK-')
        ->and($mejaA->kode_qr)->not->toBe($mejaB->kode_qr)
        ->and($mejaA->tautanQr())->toBe('http://localhost:8001/meja/'.$mejaA->kode_qr)
        ->and($mejaA->svgQr())->toContain('<svg')
        ->and($mejaA->svgQr())->not->toBe($mejaB->svgQr());

    $svgPanjang = QrCode::svg('https://contoh-domain-restoran.example.com/meja/'.$mejaA->kode_qr.'?ref=meja_vip_lantai_2');
    expect($svgPanjang)->toContain('<svg')->toContain('<path');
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
        ->assertSee($kodeAwal)
        ->assertSee($meja->tautanQr());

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

test('pesanan makan di tempat dari proyek pelanggan masuk ke dashboard dan daftar pesanan admin kasir', function () {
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

    $pesanan = Pesanan::create([
        'kode' => Pesanan::buatKode(),
        'tipe' => 'di_tempat',
        'nama' => 'Rina Kartika',
        'no_wa' => null,
        'meja_id' => $meja->id,
        'waktu' => now(),
        'jumlah_tamu' => null,
        'catatan' => 'Es sedikit',
        'total' => 36000,
        'status' => 'menunggu',
        'pembayaran' => 'belum_dibayar',
    ]);
    $pesanan->items()->create([
        'menu_id' => $menu->id,
        'nama_menu' => $menu->nama,
        'harga' => $menu->harga,
        'qty' => 2,
        'subtotal' => 36000,
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Pesanan Makan di Tempat (Scan Barcode)')
        ->assertSee($pesanan->kode)
        ->assertSee('Rina Kartika')
        ->assertSee('2x Es Kopi Susu')
        ->assertSee('Catatan: Es sedikit')
        ->assertDontSee(' tamu');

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

    $this->actingAs($admin)
        ->post(route('admin.pesanan.terima', $pesanan))
        ->assertRedirect();

    expect($pesanan->fresh()->status)->toBe('diterima')
        ->and($pesanan->fresh()->duduk_pada)->not->toBeNull()
        ->and($meja->fresh()->status)->toBe('penuh');
});

test('kasir dapat membuka bukti bayar yang diunggah dari proyek pelanggan', function () {
    $admin = User::create([
        'name' => 'Kasir',
        'username' => 'kasir',
        'email' => 'kasir@mejaku.test',
        'password' => bcrypt('rahasia123'),
    ]);
    $meja = Meja::create(['nomor' => 'B3', 'kapasitas' => 4]);

    $dirTemp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mejaku_test_bukti_'.uniqid();
    mkdir($dirTemp.DIRECTORY_SEPARATOR.'bukti', 0777, true);
    $fileBukti = $dirTemp.DIRECTORY_SEPARATOR.'bukti'.DIRECTORY_SEPARATOR.'tes.png';
    file_put_contents($fileBukti, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

    config()->set('resto.pelanggan_storage_path', $dirTemp);

    $pesanan = Pesanan::create([
        'kode' => Pesanan::buatKode(),
        'tipe' => 'di_tempat',
        'nama' => 'Siti Aminah',
        'no_wa' => null,
        'meja_id' => $meja->id,
        'waktu' => now(),
        'jumlah_tamu' => null,
        'total' => 20000,
        'status' => 'menunggu',
        'pembayaran' => 'belum_dibayar',
        'bukti_bayar' => 'bukti/tes.png',
    ]);

    try {
        $this->actingAs($admin)
            ->get(route('admin.pesanan.bukti', $pesanan))
            ->assertOk();
    } finally {
        @unlink($fileBukti);
        @rmdir($dirTemp.DIRECTORY_SEPARATOR.'bukti');
        @rmdir($dirTemp);
    }
});
