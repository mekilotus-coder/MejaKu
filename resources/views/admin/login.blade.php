<!DOCTYPE html>
<html lang="id">
<head>
    @section('judul', 'Masuk Kasir')
    @include('partials.head')
</head>
<body class="halaman-login d-flex align-items-center min-vh-100">
<div class="container mini">
    <div class="card card-body p-4 shadow">
        <div class="text-center mb-3">
            <img src="{{ asset('images/logo.svg') }}" alt="" width="56" height="56">
            <h1 class="h4 fw-bold mt-2">Masuk Kasir / Admin</h1>
        </div>
        <form method="post" action="{{ route('login') }}">
            @csrf
            <label class="form-label" for="username">Username</label>
            <input type="text" id="username" name="username" class="form-control mb-3" value="{{ old('username') }}" required autofocus autocomplete="username">
            <label class="form-label" for="password">Kata sandi</label>
            <div class="input-group mb-3">
                <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
                <button type="button" class="btn btn-outline-secondary" data-lihat="#password" aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
            </div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="ingat" id="ingat" value="1"><label class="form-check-label" for="ingat">Ingat saya</label></div>
            <button class="btn btn-brand w-100">Masuk</button>
        </form>
        <a href="{{ config('resto.pelanggan_url') }}" target="_blank" rel="noopener" class="small text-center mt-3">Buka halaman pelanggan</a>
    </div>
</div>
@include('partials.scripts')
</body>
</html>
