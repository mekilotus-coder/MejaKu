<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="bg-admin">
@php
    $navigasi = [
        ['dashboard', 'dashboard', 'speedometer2', 'Dashboard'],
        ['admin.pesanan.index', 'admin.pesanan.*', 'receipt', 'Pesanan'],
        ['admin.menu.index', 'admin.menu.*', 'cup-hot', 'Menu'],
        ['admin.meja.index', 'admin.meja.*', 'grid-3x3-gap', 'Meja'],
        ['admin.penjualan', 'admin.penjualan*', 'bar-chart', 'Penjualan'],
    ];
@endphp
<header class="navbar navbar-dark bg-brand d-lg-none sticky-top px-3 d-print-none">
    <span class="navbar-brand fw-bold">MejaKu Kasir</span>
    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sisi" aria-label="Buka menu"><span class="navbar-toggler-icon"></span></button>
</header>
<div class="d-lg-flex">
    <aside class="offcanvas-lg offcanvas-start sidebar text-bg-dark d-print-none" id="sisi" tabindex="-1">
        <div class="offcanvas-header">
            <strong>Menu Kasir</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sisi" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body flex-column p-3">
            <a href="{{ route('dashboard') }}" class="d-none d-lg-flex align-items-center gap-2 text-white text-decoration-none fs-5 fw-bold mb-4">
                <img src="{{ asset('images/logo.svg') }}" alt="" width="34" height="34"> MejaKu
            </a>
            <nav class="nav nav-pills flex-column gap-1">
                @foreach ($navigasi as [$rute, $pola, $ikon, $label])
                    <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs($pola) ? 'active' : '' }}" href="{{ route($rute) }}">
                        <span><i class="bi bi-{{ $ikon }} me-2"></i>{{ $label }}</span>
                        @if ($rute === 'admin.pesanan.index' && $jumlahPesananMenunggu > 0)
                            <span class="badge rounded-pill text-bg-warning">{{ $jumlahPesananMenunggu }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <hr>
            <div class="small text-white-50 mb-2">{{ auth()->user()->name }}</div>
            <a class="btn btn-sm btn-outline-light mb-2" href="{{ config('resto.pelanggan_url') }}" target="_blank" rel="noopener">Lihat halaman pelanggan</a>
            <a class="btn btn-sm btn-outline-light mb-2" href="{{ route('admin.sandi') }}">Ganti username &amp; kata sandi</a>
            <form method="post" action="{{ route('admin.logout') }}" data-konfirmasi="Keluar dari akun kasir?">
                @csrf
                <button class="btn btn-sm btn-danger w-100">Keluar</button>
            </form>
        </div>
    </aside>
    <main class="flex-grow-1 p-3 p-lg-4 konten-admin">
        <div id="pantau" data-url="{{ route('admin.cek-baru') }}" data-id="{{ $idPesananTerakhir }}"></div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h1 class="h4 fw-bold mb-0">@yield('judul')</h1>
            <div class="d-print-none">@yield('aksi')</div>
        </div>
        @yield('konten')
    </main>
</div>
@include('partials.scripts')
</body>
</html>
