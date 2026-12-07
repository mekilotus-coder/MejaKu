@extends('layouts.admin')
@section('judul', 'Ganti Kata Sandi')
@section('konten')
<form method="post" action="{{ route('admin.sandi.ubah') }}" class="card card-body mini ms-0">
    @csrf @method('put')
    @foreach (['sandi_lama' => 'Kata sandi lama', 'password' => 'Kata sandi baru (minimal 8 karakter)', 'password_confirmation' => 'Ulangi kata sandi baru'] as $nama => $label)
        <label class="form-label" for="{{ $nama }}">{{ $label }}</label>
        <input type="password" id="{{ $nama }}" name="{{ $nama }}" class="form-control mb-3 @error($nama) is-invalid @enderror" required>
    @endforeach
    <button class="btn btn-brand">Simpan</button>
</form>
@endsection
