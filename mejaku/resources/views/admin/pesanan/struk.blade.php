<!DOCTYPE html>
<html lang="id">
<head>
    @section('judul', 'Struk '.$pesanan->kode)
    @include('partials.head')
</head>
<body class="bg-white">
<div class="struk">
    <div class="text-center"><strong class="fs-5">MejaKu</strong><br>{{ config('resto.alamat') }}<br>{{ config('resto.telepon') }}</div>
    <hr>
    <div>Kode: {{ $pesanan->kode }}<br>Tanggal: {{ ($pesanan->dibayar_pada ?? $pesanan->waktu)->format('d/m/Y H:i') }}<br>Pelanggan: {{ $pesanan->nama }}<br>Meja: {{ $pesanan->meja->nomor }}</div>
    <hr>
    @foreach ($pesanan->items as $item)
        <div>{{ $item->nama_menu }}</div>
        <div class="d-flex justify-content-between"><span>{{ $item->qty }} x {{ number_format($item->harga, 0, ',', '.') }}</span><span>{{ number_format($item->subtotal, 0, ',', '.') }}</span></div>
    @endforeach
    <hr>
    <div class="d-flex justify-content-between fw-bold"><span>TOTAL</span><span>{{ rupiah($pesanan->total) }}</span></div>
    @if ($pesanan->pembayaran === 'lunas')
        <div class="d-flex justify-content-between"><span>{{ strtoupper($pesanan->metode_bayar) }}</span><span>{{ rupiah($pesanan->uang_diterima) }}</span></div>
        <div class="d-flex justify-content-between"><span>Kembali</span><span>{{ rupiah($pesanan->uang_diterima - $pesanan->total) }}</span></div>
        <div class="text-center fw-bold mt-2">LUNAS</div>
    @else
        <div class="text-center fw-bold mt-2">BELUM DIBAYAR</div>
    @endif
    <hr>
    <div class="text-center">Terima kasih</div>
    <button class="btn btn-dark w-100 mt-3 d-print-none" onclick="window.print()">Cetak</button>
</div>
</body>
</html>
