@extends('layouts.app')
@section('judul', 'Status '.$pesanan->kode)
@section('konten')
<div class="container py-4 sempit">
    @if (session('baru'))
        @include('pelanggan.langkah', ['aktif' => 3])
    @endif
    <div class="card card-body text-center mb-3">
        <div class="text-muted small">Kode booking Anda</div>
        <div class="kode">{{ $pesanan->kode }}</div>
        <div><button type="button" class="btn btn-sm btn-outline-brand" data-salin="{{ $pesanan->kode }}"><i class="bi bi-clipboard"></i> Salin kode</button></div>
        <div class="mt-3">@include('partials.lencana')</div>
        <p class="small text-muted mt-2 mb-0">
            @switch($pesanan->status)
                @case('menunggu') Simpan kode ini. Kasir akan segera mengonfirmasi pesanan Anda. @break
                @case('diterima') Pesanan diterima. {{ $pesanan->pembayaran === 'lunas' ? 'Selamat menikmati.' : 'Bayar tunai atau QRIS di kasir setelah makan.' }} @break
                @case('selesai') Terima kasih sudah makan di MejaKu. @break
                @default {{ $pesanan->alasan }}
            @endswitch
        </p>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <dl class="row mb-0 small">
                <dt class="col-5">Nama</dt><dd class="col-7">{{ $pesanan->nama }}</dd>
                <dt class="col-5">Jenis</dt><dd class="col-7">{{ $pesanan->tipe_label }}</dd>
                <dt class="col-5">Jadwal</dt><dd class="col-7">{{ $pesanan->waktu->translatedFormat('l, d F Y H:i') }}</dd>
                <dt class="col-5">Meja</dt><dd class="col-7">{{ $pesanan->meja->nomor }}@if ($pesanan->jumlah_tamu) ({{ $pesanan->jumlah_tamu }} tamu)@endif</dd>
                @if ($pesanan->catatan)<dt class="col-5">Catatan</dt><dd class="col-7">{{ $pesanan->catatan }}</dd>@endif
            </dl>
        </div>
        <div class="card-body border-top">@include('partials.rincian')</div>
    </div>

    @if (in_array($pesanan->status, ['menunggu', 'diterima']) && $pesanan->pembayaran === 'belum_dibayar')
        <div class="card card-body mb-3">
            <h2 class="h6 fw-bold">Bukti bayar (opsional)</h2>
            <p class="small text-muted">Pembayaran dilakukan di kasir. Jika Anda sudah transfer atau membayar QRIS sebelumnya, unggah buktinya agar kasir dapat memeriksa.</p>
            @if ($pesanan->bukti_bayar)<div class="alert alert-success small py-2">Bukti bayar sudah diterima. Unggah ulang jika ingin mengganti.</div>@endif
            <form method="post" action="{{ route('pesanan.bukti', $pesanan) }}" enctype="multipart/form-data" class="d-flex flex-column flex-sm-row gap-2">
                @csrf
                <input type="file" name="bukti" class="form-control" accept="image/jpeg,image/png,image/webp" data-maks-mb="2" required>
                <button class="btn btn-brand">Unggah</button>
            </form>
        </div>
    @endif

    <div class="d-flex flex-wrap gap-2 justify-content-between">
        <a href="{{ url()->current() }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i> Perbarui status</a>
        @if ($pesanan->status === 'menunggu' && $pesanan->pembayaran === 'belum_dibayar')
            <form method="post" action="{{ route('pesanan.batal', $pesanan) }}" data-konfirmasi="Batalkan pesanan ini? Tindakan tidak dapat diurungkan.">
                @csrf
                <button class="btn btn-outline-danger">Batalkan Pesanan</button>
            </form>
        @endif
    </div>
</div>
@endsection
@if (session('baru'))
    @push('scripts')
    <script>
        Swal.fire({ icon: 'success', title: 'Pesanan terkirim', html: 'Kode booking Anda<br><strong class="fs-3">' + @json(session('baru')) + '</strong><br>Simpan kode ini untuk cek status.', confirmButtonText: 'Mengerti' });
    </script>
    @endpush
@endif
