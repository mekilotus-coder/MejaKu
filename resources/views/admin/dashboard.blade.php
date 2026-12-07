@extends('layouts.admin')
@section('judul', 'Dashboard')
@section('aksi')
    <span class="text-muted small">{{ now()->translatedFormat('l, d F Y') }}</span>
@endsection
@section('konten')
<div id="pantau" data-url="{{ route('admin.cek-baru') }}" data-id="{{ $idTerakhir }}"></div>
<div class="row g-3 mb-4">
    @foreach ([['Penjualan hari ini', rupiah($penjualanHariIni), 'cash-stack', 'success'], ['Menunggu konfirmasi', $jumlahMenunggu, 'hourglass-split', 'warning'], ['Belum dibayar', $jumlahBelumBayar, 'wallet2', 'danger'], ['Meja terisi', $meja->where('status', 'penuh')->count().' / '.$meja->count(), 'grid-3x3-gap', 'primary']] as [$label, $nilai, $ikon, $warna])
        <div class="col-6 col-xl-3">
            <div class="card card-body h-100 statistik border-{{ $warna }}">
                <div class="small text-muted"><i class="bi bi-{{ $ikon }} me-1 text-{{ $warna }}"></i>{{ $label }}</div>
                <div class="fs-4 fw-bold">{{ $nilai }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-bold">Status Meja</div>
    <div class="card-body">
        <div class="row g-2">
            @foreach ($meja as $m)
                <div class="col-6 col-md-3 col-xxl-2">
                    <div class="kartu-meja {{ $m->status }}">
                        <div class="d-flex justify-content-between"><strong class="fs-5">{{ $m->nomor }}</strong><span class="small">{{ $m->kapasitas }} org</span></div>
                        <div class="fw-semibold">{{ ucfirst($m->status) }}</div>
                        <div class="small tinggi-info">
                            @foreach ($m->pesananDuduk as $p)
                                <a href="{{ route('admin.pesanan.detail', $p) }}">{{ $p->nama }}</a>
                                <span class="d-block {{ $p->duduk_pada->diffInMinutes(now()) > config('resto.durasi_menit') ? 'text-danger fw-bold' : '' }}">Duduk sejak {{ $p->duduk_pada->format('H:i') }}</span>
                            @endforeach
                        </div>
                        @if ($m->status === 'penuh')
                            <form method="post" action="{{ route('admin.meja.kosongkan', $m) }}" data-konfirmasi="Kosongkan meja {{ $m->nomor }}?">@csrf<button class="btn btn-sm btn-danger w-100">Kosongkan Meja</button></form>
                        @else
                            <form method="post" action="{{ route('admin.meja.penuhkan', $m) }}" data-konfirmasi="Tandai meja {{ $m->nomor }} penuh (tamu langsung datang)?">@csrf<button class="btn btn-sm btn-outline-success w-100">Tandai Penuh</button></form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@foreach ([['Menunggu Konfirmasi', $menunggu], ['Pesanan Diterima (hari ini dan besok)', $berjalan]] as [$judul, $daftar])
    <div class="card mb-4">
        <div class="card-header bg-white fw-bold">{{ $judul }} <span class="badge text-bg-secondary">{{ $daftar->count() }}</span></div>
        @include('admin.pesanan.tabel', ['daftar' => $daftar])
    </div>
@endforeach
@endsection
