@extends('layouts.admin')
@section('judul', $menu->exists ? 'Ubah Menu' : 'Tambah Menu')
@section('konten')
<form method="post" action="{{ $menu->exists ? route('admin.menu.update', $menu) : route('admin.menu.store') }}" enctype="multipart/form-data" class="card card-body sempit ms-0">
    @csrf @if ($menu->exists) @method('put') @endif
    <div class="row g-3">
        <div class="col-12"><label class="form-label" for="nama">Nama menu</label><input id="nama" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $menu->nama) }}" maxlength="100" required>@error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="kategori">Kategori</label><select id="kategori" name="kategori" class="form-select" required><option value="">Pilih kategori</option>@foreach (\App\Models\Menu::KATEGORI as $k => $l)<option value="{{ $k }}" @selected(old('kategori', $menu->kategori) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="harga">Harga</label><div class="input-group has-validation"><span class="input-group-text">Rp</span><input id="harga" name="harga" inputmode="numeric" data-rupiah class="form-control @error('harga') is-invalid @enderror" value="{{ old('harga', $menu->harga ? number_format($menu->harga, 0, ',', '.') : '') }}" required>@error('harga')<div class="invalid-feedback">{{ $message }}</div>@enderror</div></div>
        <div class="col-12"><label class="form-label" for="deskripsi">Deskripsi</label><textarea id="deskripsi" name="deskripsi" class="form-control" rows="2" maxlength="255">{{ old('deskripsi', $menu->deskripsi) }}</textarea></div>
        <div class="col-12">
            <label class="form-label" for="foto">Foto (JPG, PNG, WEBP, maksimal 2 MB)</label>
            <input type="file" id="foto" name="foto" class="form-control @error('foto') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" data-maks-mb="2" data-pratinjau="#pratinjau">
            @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <img id="pratinjau" src="{{ $menu->gambar_url }}" alt="Pratinjau" class="pratinjau mt-2">
        </div>
        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="tersedia" value="1" id="tersedia" @checked(old('_token') ? old('tersedia') : $menu->tersedia)><label class="form-check-label" for="tersedia">Menu tersedia</label></div></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-brand">Simpan</button><a href="{{ route('admin.menu.index') }}" class="btn btn-outline-secondary">Batal</a></div>
    </div>
</form>
@endsection
