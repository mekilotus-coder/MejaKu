@extends('layouts.admin')
@section('judul', 'Kelola Meja')
@section('aksi')<a href="{{ route('admin.meja.create') }}" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Tambah Meja</a>@endsection
@section('konten')
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0 tabel-kartu">
            <thead><tr><th>Nomor</th><th>Kapasitas</th><th>Lokasi</th><th>Status</th><th>Tautan meja (untuk QR)</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($meja as $m)
                    <tr>
                        <td data-label="Nomor"><strong>{{ $m->nomor }}</strong></td>
                        <td data-label="Kapasitas">{{ $m->kapasitas }} orang</td>
                        <td data-label="Lokasi">{{ $m->lokasi ?: '-' }}</td>
                        <td data-label="Status"><span class="badge text-bg-{{ $m->status === 'penuh' ? 'danger' : 'success' }}">{{ ucfirst($m->status) }}</span></td>
                        <td data-label="Tautan"><button type="button" class="btn btn-sm btn-outline-secondary" data-salin="{{ route('home', ['meja' => $m->nomor]) }}">Salin tautan</button></td>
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
