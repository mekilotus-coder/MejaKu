@extends('layouts.admin')
@section('judul', 'Kelola Meja')
@section('aksi')
    <a href="{{ route('admin.meja.cetak-semua') }}" target="_blank" class="btn btn-outline-dark me-1"><i class="bi bi-qr-code"></i> Cetak Semua Barcode</a>
    <a href="{{ route('admin.meja.create') }}" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Tambah Meja</a>
@endsection
@section('konten')
@php($hostQr = parse_url($baseUrlQr, PHP_URL_HOST))
<div class="card card-body mb-3">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div>
            <div class="fw-bold mb-1">
                <i class="bi bi-phone me-1 text-brand"></i>Alamat Server untuk Scan Barcode HP
                @if (in_array(strtolower((string) $hostQr), ['localhost', '127.0.0.1', '::1'], true))
                    <span class="badge text-bg-danger ms-1">Tidak bisa dibuka dari HP</span>
                @else
                    <span class="badge text-bg-success ms-1">Siap di-scan HP</span>
                @endif
            </div>
            <div class="small text-muted">
                Barcode saat ini mengarah ke: <code>{{ $baseUrlQr }}/meja/&lt;kode&gt;</code>
                <br>Agar HP bisa membuka menu saat scan barcode: sambungkan HP &amp; komputer ke <strong>Wi-Fi yang sama</strong>, lalu jalankan server dengan <code>php artisan serve --host=0.0.0.0 --port=8000</code> (atau pakai Laragon/XAMPP).
            </div>
        </div>
        <form method="post" action="{{ route('admin.meja.base-url') }}" class="d-flex flex-wrap gap-2 align-items-center">
            @csrf
            <input type="url" name="base_url" class="form-control form-control-sm" style="min-width: 240px;" value="{{ old('base_url', $baseUrlQr) }}" placeholder="http://{{ $ipLokal ?: '192.168.1.10' }}:8000">
            <button type="submit" class="btn btn-sm btn-brand">Simpan URL</button>
            @if ($pakaiOverride)
                <button type="submit" name="reset" value="1" class="btn btn-sm btn-outline-secondary">Otomatis</button>
            @endif
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0 tabel-kartu">
            <thead><tr><th>Nomor</th><th>Kapasitas</th><th>Lokasi</th><th>Status</th><th>Barcode Makan di Tempat</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($meja as $m)
                    <tr>
                        <td data-label="Nomor"><strong>{{ $m->nomor }}</strong></td>
                        <td data-label="Kapasitas">{{ $m->kapasitas }} orang</td>
                        <td data-label="Lokasi">{{ $m->lokasi ?: '-' }}</td>
                        <td data-label="Status"><span class="badge text-bg-{{ $m->status === 'penuh' ? 'danger' : 'success' }}">{{ ucfirst($m->status) }}</span></td>
                        <td data-label="Barcode">
                            <div class="d-inline-flex align-items-center gap-3 flex-wrap justify-content-end justify-content-md-start">
                                <a href="{{ route('admin.meja.barcode', $m) }}" target="_blank" class="border rounded bg-white p-1 d-inline-block" title="Buka & cetak barcode Meja {{ $m->nomor }}">
                                    {!! $m->svgQr(64) !!}
                                </a>
                                <div class="text-start">
                                    <div class="small fw-semibold"><code>{{ $m->kode_qr }}</code></div>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <a href="{{ route('admin.meja.barcode', $m) }}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="bi bi-printer"></i> Cetak</a>
                                        <a href="{{ route('admin.meja.unduh-barcode', $m) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i> SVG</a>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-salin="{{ $m->tautanQr() }}">Salin</button>
                                        <form method="post" action="{{ route('admin.meja.reset-qr', $m) }}" data-konfirmasi="Buat ulang barcode Meja {{ $m->nomor }}? Barcode lama tidak akan bisa dipakai lagi.">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-warning">Reset</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td data-label="Aksi" class="text-end"><div class="d-inline-flex gap-1"><a href="{{ route('admin.meja.edit', $m) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                            @if (! $m->pesanan_count)<form method="post" action="{{ route('admin.meja.destroy', $m) }}" data-konfirmasi="Hapus meja {{ $m->nomor }}?">@csrf @method('delete')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>@endif</div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada meja.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
