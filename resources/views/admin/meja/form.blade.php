@extends('layouts.admin')
@section('judul', $meja->exists ? 'Ubah Meja' : 'Tambah Meja')
@section('konten')
<form method="post" action="{{ $meja->exists ? route('admin.meja.update', $meja) : route('admin.meja.store') }}" class="card card-body mini ms-0">
    @csrf @if ($meja->exists) @method('put') @endif
    @foreach ([['nomor', 'Nomor meja', 'text', 'Contoh: A5'], ['kapasitas', 'Kapasitas (orang)', 'number', ''], ['lokasi', 'Lokasi (opsional)', 'text', 'Contoh: Teras']] as [$nama, $label, $jenis, $contoh])
        <label class="form-label" for="{{ $nama }}">{{ $label }}</label>
        <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $jenis }}" placeholder="{{ $contoh }}" class="form-control mb-1 @error($nama) is-invalid @enderror" value="{{ old($nama, $meja->$nama) }}" @required($nama !== 'lokasi') @if ($jenis === 'number') min="1" max="50" @else maxlength="{{ $nama === 'nomor' ? 10 : 50 }}" @endif>
        <div class="text-danger small mb-3">@error($nama){{ $message }}@enderror</div>
    @endforeach
    <div class="d-flex gap-2"><button class="btn btn-brand">Simpan</button><a href="{{ route('admin.meja.index') }}" class="btn btn-outline-secondary">Batal</a></div>
</form>
@endsection
