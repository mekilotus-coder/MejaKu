@extends('layouts.app')
@section('judul', 'Cek Pesanan')
@section('konten')
<div class="container py-5 mini">
    <div class="card card-body p-4 text-center">
        <i class="bi bi-search display-5 text-brand"></i>
        <h1 class="h4 fw-bold mt-2">Cek Status Pesanan</h1>
        <p class="text-muted">Masukkan kode booking yang Anda terima.</p>
        <form method="post" action="{{ route('cek') }}">
            @csrf
            <input type="text" name="kode" class="form-control form-control-lg text-center text-uppercase mb-3" placeholder="MJ-XXXXXX" value="{{ old('kode') }}" maxlength="12" required autofocus autocomplete="off" aria-label="Kode booking">
            <button class="btn btn-brand btn-lg w-100">Cek Sekarang</button>
        </form>
    </div>
</div>
@endsection
