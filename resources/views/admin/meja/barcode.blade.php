<!DOCTYPE html>
<html lang="id">
<head>
    @section('judul', 'Barcode Meja '.$meja->nomor)
    @include('partials.head')
</head>
<body class="bg-white">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
        <a href="{{ route('admin.meja.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.meja.unduh-barcode', $meja) }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-download"></i> Unduh SVG</a>
            <button type="button" class="btn btn-sm btn-brand" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
        </div>
    </div>

    <div class="card mx-auto text-center p-4" style="max-width: 360px;">
        <div class="fw-bold text-brand fs-5">MejaKu</div>
        <div class="small text-muted mb-2">Makan di Tempat</div>
        <div class="display-6 fw-bold mb-1">Meja {{ $meja->nomor }}</div>
        <div class="small text-muted mb-3">
            Maks {{ $meja->kapasitas }} tamu @if ($meja->lokasi) &bull; {{ $meja->lokasi }} @endif
        </div>
        <div class="bg-white p-2 border rounded d-inline-block mx-auto mb-3">
            {!! $meja->svgQr(240) !!}
        </div>
        <div class="small fw-semibold mb-1">Scan barcode untuk melihat menu &amp; memesan</div>
        <div class="small text-muted"><code>{{ $meja->kode_qr }}</code></div>
        <div class="small text-muted text-break mt-1">{{ $meja->tautanQr() }}</div>
    </div>
</div>
</body>
</html>
