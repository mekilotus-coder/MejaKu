@extends('layouts.app')
@section('judul', 'Menu')
@section('konten')
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-3">
            <div class="col-md-7">
                <span class="badge bg-light text-dark mb-2"><i class="bi bi-calendar-check me-1"></i>Reservasi Meja</span>
                <h1 class="display-6 fw-bold">Reservasi meja dan pesan menu tanpa antre</h1>
                <p class="lead fs-6">Pilih menu, tentukan jadwal dan meja, lalu bayar tunai atau QRIS di kasir. Sudah di restoran? <strong>Scan barcode di meja Anda</strong> untuk pesan Makan di Tempat.</p>
                <a href="#daftar-menu" class="btn btn-light fw-semibold me-2 mb-2">Lihat Menu</a>
                <a href="{{ route('cek.form') }}" class="btn btn-outline-light mb-2">Cek Pesanan</a>
            </div>
            <div class="col-md-5 text-center d-none d-md-block"><img src="{{ asset('images/hero.svg') }}" alt="Ilustrasi hidangan" class="img-fluid hero-img"></div>
        </div>
    </div>
</section>

<div class="container" id="daftar-menu">
    <div class="d-flex flex-column flex-md-row gap-2 justify-content-between my-4">
        <div class="btn-group" role="group" aria-label="Filter kategori">
            <button type="button" class="btn btn-outline-brand active" data-kategori="semua">Semua</button>
            @foreach (\App\Models\Menu::KATEGORI as $kunci => $label)
                <button type="button" class="btn btn-outline-brand" data-kategori="{{ $kunci }}">{{ $label }}</button>
            @endforeach
        </div>
        <input type="search" id="cari-menu" class="form-control cari" placeholder="Cari menu..." aria-label="Cari menu">
    </div>

    @foreach (\App\Models\Menu::KATEGORI as $kunci => $label)
        <section class="bagian-menu mb-4" data-bagian="{{ $kunci }}">
            <h2 class="h4 fw-bold mb-3">{{ $label }}</h2>
            <div class="row g-3">
                @forelse ($menus->get($kunci, []) as $menu)
                    <div class="col-6 col-md-4 col-lg-3 item-menu" data-nama="{{ mb_strtolower($menu->nama) }}">
                        <div class="card h-100 kartu-menu {{ $menu->tersedia ? '' : 'habis' }}">
                            <img src="{{ $menu->gambar_url }}" class="card-img-top foto-menu" alt="{{ $menu->nama }}" loading="lazy">
                            <div class="card-body d-flex flex-column p-2 p-md-3">
                                <h3 class="h6 fw-bold mb-1">{{ $menu->nama }}</h3>
                                <p class="small text-muted flex-grow-1 mb-2">{{ $menu->deskripsi }}</p>
                                <div class="fw-bold text-brand mb-2">{{ rupiah($menu->harga) }}</div>
                                @if ($menu->tersedia)
                                    <form method="post" action="{{ route('keranjang.tambah', $menu) }}" class="form-tambah">
                                        @csrf
                                        <input type="hidden" name="qty" value="1">
                                        <button class="btn btn-brand btn-sm w-100"><i class="bi bi-plus-lg"></i> Tambah</button>
                                    </form>
                                @else
                                    <button class="btn btn-secondary btn-sm w-100" disabled>Habis</button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted">Belum ada menu.</p>
                @endforelse
            </div>
        </section>
    @endforeach
    <p id="menu-kosong" class="text-center text-muted py-5 d-none">Menu yang dicari tidak ditemukan.</p>
</div>

@php($isi = app(\App\Support\Keranjang::class)->jumlah())
<a href="{{ route('keranjang.index') }}" id="bar-keranjang" class="btn btn-brand shadow-lg bar-keranjang {{ $isi ? '' : 'd-none' }}">
    <i class="bi bi-bag-check me-2"></i>Lanjut ke Keranjang (<span class="angka-keranjang">{{ $isi }}</span>)
</a>
@endsection
