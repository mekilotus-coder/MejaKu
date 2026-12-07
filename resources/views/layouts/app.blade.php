<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-md navbar-dark bg-brand sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ route('home') }}">
            <img src="{{ asset('images/logo.svg') }}" alt="" width="34" height="34"> MejaKu
        </a>
        <div class="d-flex align-items-center gap-2 order-md-2">
            @unless (request()->routeIs('makan-ditempat.*'))
                <a href="{{ route('keranjang.index') }}" class="btn btn-light position-relative" aria-label="Keranjang">
                    <i class="bi bi-bag"></i> <span class="d-none d-sm-inline">Keranjang</span>
                    <span id="badge-keranjang" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-dark {{ $jumlahKeranjang ? '' : 'd-none' }}">{{ $jumlahKeranjang }}</span>
                </a>
            @endunless
            <button class="navbar-toggler ms-1" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
        <div class="collapse navbar-collapse order-md-1" id="nav">
            <ul class="navbar-nav ms-md-4">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Reservasi</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('cek*', 'pesanan.status') ? 'active' : '' }}" href="{{ route('cek.form') }}">Cek Pesanan</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Kasir</a></li>
            </ul>
        </div>
    </div>
</nav>

<main class="flex-grow-1">
    @yield('konten')
</main>

<footer class="footer mt-5 py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2 small">
        <div><strong>MejaKu</strong><br>{{ config('resto.alamat') }}</div>
        <div class="text-md-end">Buka {{ config('resto.jam_buka') }} - {{ config('resto.jam_tutup') }}<br>{{ config('resto.telepon') }}</div>
    </div>
</footer>
@include('partials.scripts')
</body>
</html>
