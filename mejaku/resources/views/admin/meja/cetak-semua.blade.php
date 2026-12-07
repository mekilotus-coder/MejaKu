<!DOCTYPE html>
<html lang="id">
<head>
    @section('judul', 'Cetak Semua Barcode Meja')
    @include('partials.head')
</head>
<body class="bg-white">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <div>
            <h1 class="h4 fw-bold mb-0">Barcode Meja Makan di Tempat</h1>
            <small class="text-muted">Setiap meja memiliki barcode unik yang berbeda-beda.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.meja.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
            <button type="button" class="btn btn-sm btn-brand" onclick="window.print()"><i class="bi bi-printer"></i> Cetak Semua</button>
        </div>
    </div>

    <div class="row g-3">
        @forelse ($meja as $m)
            <div class="col-6 col-md-4">
                <div class="card text-center p-3 h-100" style="break-inside: avoid;">
                    <div class="fw-bold text-brand">MejaKu</div>
                    <div class="h4 fw-bold mb-0">Meja {{ $m->nomor }}</div>
                    <div class="small text-muted mb-2">
                        Maks {{ $m->kapasitas }} tamu @if ($m->lokasi) &bull; {{ $m->lokasi }} @endif
                    </div>
                    <div class="d-inline-block mx-auto mb-2">
                        {!! $m->svgQr(170) !!}
                    </div>
                    <div class="small fw-semibold">Scan untuk lihat menu &amp; pesan</div>
                    <div class="small text-muted"><code>{{ $m->kode_qr }}</code></div>
                </div>
            </div>
        @empty
            <p class="text-muted">Belum ada meja.</p>
        @endforelse
    </div>
</div>
</body>
</html>
