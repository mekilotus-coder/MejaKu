@extends('layouts.admin')
@section('judul', 'Pesanan '.$pesanan->kode)
@section('aksi')
    <a href="{{ route('admin.pesanan.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
    <a href="{{ route('admin.pesanan.struk', $pesanan) }}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="bi bi-printer"></i> Struk</a>
@endsection
@section('konten')
<div class="row g-3">
    <div class="col-xl-7">
        <div class="card mb-3">
            <div class="card-body">
                <div class="mb-2">@include('partials.lencana') @if ($pesanan->terlambat)<span class="badge text-bg-danger">Lewat toleransi {{ config('resto.toleransi_menit') }} menit</span>@endif</div>
                <dl class="row mb-0">
                    <dt class="col-sm-3">Pelanggan</dt><dd class="col-sm-9">{{ $pesanan->nama }}</dd>
                    <dt class="col-sm-3">WhatsApp</dt><dd class="col-sm-9">
                        @if ($pesanan->no_wa)
                            {{ $pesanan->no_wa }}
                            <a class="btn btn-sm btn-success ms-2" target="_blank" rel="noopener" href="{{ \App\Support\NomorWa::tautan($pesanan->no_wa, "Halo {$pesanan->nama}, pesanan {$pesanan->kode} di MejaKu berstatus: {$pesanan->status_label}.") }}"><i class="bi bi-whatsapp"></i> Kirim kabar</a>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </dd>
                    <dt class="col-sm-3">Jenis</dt><dd class="col-sm-9">{{ $pesanan->tipe_label }}</dd>
                    <dt class="col-sm-3">Jadwal</dt><dd class="col-sm-9">{{ $pesanan->waktu->translatedFormat('l, d F Y H:i') }}</dd>
                    <dt class="col-sm-3">Meja</dt><dd class="col-sm-9">{{ $pesanan->meja->nomor }}@if ($pesanan->jumlah_tamu) ({{ $pesanan->jumlah_tamu }} tamu)@endif, status meja: {{ ucfirst($pesanan->meja->status) }}</dd>
                    <dt class="col-sm-3">Catatan</dt><dd class="col-sm-9">{{ $pesanan->catatan ?: '-' }}</dd>
                    @if ($pesanan->alasan)<dt class="col-sm-3">Alasan</dt><dd class="col-sm-9">{{ $pesanan->alasan }}</dd>@endif
                    @if ($pesanan->pembayaran === 'lunas')<dt class="col-sm-3">Dibayar</dt><dd class="col-sm-9">{{ strtoupper($pesanan->metode_bayar) }}, {{ rupiah($pesanan->uang_diterima) }} (kembalian {{ rupiah($pesanan->uang_diterima - $pesanan->total) }})</dd>@endif
                </dl>
            </div>
        </div>
        <div class="card card-body">@include('partials.rincian')</div>
    </div>
    <div class="col-xl-5">
        <div class="card card-body mb-3">
            <h2 class="h6 fw-bold">Tindakan</h2>
            <div class="d-grid gap-2">
                @if ($pesanan->status === 'menunggu')
                    <form method="post" action="{{ route('admin.pesanan.terima', $pesanan) }}" class="d-grid">@csrf<button class="btn btn-success btn-lg"><i class="bi bi-check-lg"></i> Terima</button></form>
                    <form method="post" action="{{ route('admin.pesanan.tolak', $pesanan) }}" class="d-grid" data-alasan="Tolak pesanan ini?">@csrf<input type="hidden" name="alasan"><button class="btn btn-outline-danger">Tolak</button></form>
                @endif
                @if ($pesanan->status === 'diterima')
                    @if (! $pesanan->duduk_pada && $pesanan->waktu->isToday())
                        <form method="post" action="{{ route('admin.pesanan.datang', $pesanan) }}" class="d-grid" data-konfirmasi="Tamu sudah datang? Meja akan ditandai penuh.">@csrf<button class="btn btn-primary">Tamu Sudah Datang</button></form>
                    @endif
                    @if ($pesanan->pembayaran === 'belum_dibayar')
                        <form method="post" action="{{ route('admin.pesanan.lunas', $pesanan) }}" id="form-bayar" data-total="{{ $pesanan->total }}" class="border rounded p-3">
                            @csrf
                            <label class="form-label fw-semibold" for="metode">Metode bayar</label>
                            <select name="metode_bayar" id="metode" class="form-select mb-2" required>
                                <option value="">Pilih metode</option><option value="tunai">Tunai</option><option value="qris">QRIS</option>
                            </select>
                            <div id="blok-tunai" class="d-none">
                                <label class="form-label" for="uang">Uang diterima</label>
                                <input type="text" inputmode="numeric" name="uang_diterima" id="uang" class="form-control mb-2" data-rupiah autocomplete="off">
                                <button type="button" class="btn btn-sm btn-outline-secondary mb-2" id="uang-pas">Uang pas</button>
                                <div class="mb-2">Kembalian: <strong id="kembalian">-</strong></div>
                            </div>
                            <button class="btn btn-success w-100">Tandai Lunas</button>
                        </form>
                        <form method="post" action="{{ route('admin.pesanan.batalkan', $pesanan) }}" class="d-grid" data-alasan="Batalkan pesanan ini?">@csrf<input type="hidden" name="alasan"><button class="btn btn-outline-danger">Batalkan Pesanan</button></form>
                    @else
                        <form method="post" action="{{ route('admin.pesanan.selesai', $pesanan) }}" class="d-grid" data-konfirmasi="Selesaikan pesanan? Jika tamu sedang duduk, meja akan dikosongkan.">@csrf<button class="btn btn-dark">Selesaikan Pesanan</button></form>
                    @endif
                @endif
                @if (in_array($pesanan->status, ['selesai', 'ditolak', 'dibatalkan']))<p class="text-muted mb-0">Pesanan sudah ditutup.</p>@endif
            </div>
        </div>
        <div class="card card-body">
            <h2 class="h6 fw-bold">Bukti bayar</h2>
            @if ($pesanan->bukti_bayar)
                <a href="{{ route('admin.pesanan.bukti', $pesanan) }}" target="_blank"><img src="{{ route('admin.pesanan.bukti', $pesanan) }}" class="img-fluid rounded bukti" alt="Bukti bayar"></a>
            @else
                <p class="text-muted small mb-0">Pelanggan belum mengunggah bukti bayar (pembayaran dapat dilakukan di kasir).</p>
            @endif
        </div>
    </div>
</div>
@endsection
