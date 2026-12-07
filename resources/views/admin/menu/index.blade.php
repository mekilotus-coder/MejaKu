@extends('layouts.admin')
@section('judul', 'Kelola Menu')
@section('aksi')<a href="{{ route('admin.menu.create') }}" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Tambah Menu</a>@endsection
@section('konten')
<form method="get" class="row g-2 mb-3">
    <div class="col-12 col-md-5"><input type="search" name="cari" class="form-control" placeholder="Cari nama menu" value="{{ request('cari') }}"></div>
    <div class="col-8 col-md-3"><select name="kategori" class="form-select" aria-label="Kategori"><option value="">Semua kategori</option>@foreach (\App\Models\Menu::KATEGORI as $k => $l)<option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-4 col-md-2"><button class="btn btn-outline-dark w-100">Cari</button></div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0 tabel-kartu">
            <thead><tr><th>Menu</th><th>Kategori</th><th>Harga</th><th>Ketersediaan</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($menus as $menu)
                    <tr>
                        <td data-label="Menu"><div class="d-flex align-items-center gap-2"><img src="{{ $menu->gambar_url }}" class="thumb" alt=""><strong>{{ $menu->nama }}</strong></div></td>
                        <td data-label="Kategori">{{ \App\Models\Menu::KATEGORI[$menu->kategori] }}</td>
                        <td data-label="Harga">{{ rupiah($menu->harga) }}</td>
                        <td data-label="Ketersediaan"><form method="post" action="{{ route('admin.menu.toggle', $menu) }}">@csrf<button class="btn btn-sm {{ $menu->tersedia ? 'btn-success' : 'btn-secondary' }}" title="Klik untuk mengubah">{{ $menu->tersedia ? 'Tersedia' : 'Habis' }}</button></form></td>
                        <td data-label="Aksi" class="text-end"><div class="d-inline-flex gap-1"><a href="{{ route('admin.menu.edit', $menu) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                            <form method="post" action="{{ route('admin.menu.destroy', $menu) }}" data-konfirmasi="Hapus menu {{ $menu->nama }}?">@csrf @method('delete')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada menu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $menus->links() }}</div>
@endsection
