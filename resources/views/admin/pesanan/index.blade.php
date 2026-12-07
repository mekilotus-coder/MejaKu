@extends('layouts.admin')
@section('judul', 'Daftar Pesanan')
@section('konten')
<form class="card card-body mb-3" method="get">
    <div class="row g-2">
        <div class="col-12 col-lg-3"><input type="search" name="cari" class="form-control" placeholder="Kode, nama, atau no. WA" value="{{ $filter['cari'] ?? '' }}"></div>
        @foreach (['status' => ['Semua status', collect(\App\Models\Pesanan::STATUS)->map(fn ($s) => $s[0])], 'pembayaran' => ['Semua pembayaran', ['belum_dibayar' => 'Belum Dibayar', 'lunas' => 'Lunas']], 'tipe' => ['Semua jenis', \App\Models\Pesanan::TIPE]] as $nama => [$kosong, $opsi])
            <div class="col-6 col-lg-2">
                <select name="{{ $nama }}" class="form-select" aria-label="{{ $kosong }}">
                    <option value="">{{ $kosong }}</option>
                    @foreach ($opsi as $nilai => $label)<option value="{{ $nilai }}" @selected(($filter[$nama] ?? '') === $nilai)>{{ $label }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <div class="col-6 col-lg-2"><input type="date" name="tanggal" class="form-control" value="{{ $filter['tanggal'] ?? '' }}" aria-label="Tanggal"></div>
        <div class="col-12 col-lg-1 d-flex gap-1"><button class="btn btn-brand flex-fill" aria-label="Cari"><i class="bi bi-search"></i></button><a href="{{ route('admin.pesanan.index') }}" class="btn btn-outline-secondary" aria-label="Reset"><i class="bi bi-x-lg"></i></a></div>
    </div>
</form>
<div class="card">@include('admin.pesanan.tabel', ['daftar' => $pesanan])</div>
<div class="mt-3">{{ $pesanan->links() }}</div>
@endsection
