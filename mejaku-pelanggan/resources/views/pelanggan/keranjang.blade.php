@extends('layouts.app')
@section('judul', 'Keranjang')
@section('konten')
<div class="container py-4 sempit">
    @include('pelanggan.langkah', ['aktif' => 1])
    <h1 class="h4 fw-bold mb-3">Keranjang Anda</h1>

    @if ($baris->isEmpty())
        <div class="card card-body text-center py-5">
            <i class="bi bi-bag display-4 text-muted"></i>
            <p class="mt-3">Keranjang masih kosong.</p>
            <div><a href="{{ route('home') }}" class="btn btn-brand">Pilih Menu</a></div>
        </div>
    @else
        <div class="card">
            <ul class="list-group list-group-flush">
                @foreach ($baris as $b)
                    <li class="list-group-item d-flex gap-3 align-items-center">
                        <img src="{{ $b->menu->gambar_url }}" alt="" class="thumb">
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold">{{ $b->menu->nama }}</div>
                            <div class="small text-muted">{{ rupiah($b->menu->harga) }}</div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <form method="post" action="{{ route('keranjang.ubah', $b->menu->id) }}" class="form-qty input-group input-group-sm qty">
                                    @csrf @method('patch')
                                    <button type="button" class="btn btn-outline-secondary" data-ubah="-1" aria-label="Kurangi" @disabled($b->qty <= 1)>-</button>
                                    <input type="number" name="qty" class="form-control text-center" value="{{ $b->qty }}" min="1" max="{{ config('resto.maks_qty') }}" aria-label="Jumlah">
                                    <button type="button" class="btn btn-outline-secondary" data-ubah="1" aria-label="Tambah" @disabled($b->qty >= config('resto.maks_qty'))>+</button>
                                </form>
                                <form method="post" action="{{ route('keranjang.hapus', $b->menu->id) }}" data-konfirmasi="Hapus {{ $b->menu->nama }} dari keranjang?">
                                    @csrf @method('delete')
                                    <button class="btn btn-sm btn-link text-danger">Hapus</button>
                                </form>
                            </div>
                        </div>
                        <div class="fw-bold text-end text-nowrap">{{ rupiah($b->subtotal) }}</div>
                    </li>
                @endforeach
            </ul>
            <div class="card-footer d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span>{{ rupiah($total) }}</span></div>
        </div>
        <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-3">
            <a href="{{ route('home') }}" class="btn btn-outline-secondary">Tambah Menu Lain</a>
            <a href="{{ route('pesanan.form') }}" class="btn btn-brand btn-lg">Lanjut Isi Data</a>
        </div>
    @endif
</div>
@endsection
