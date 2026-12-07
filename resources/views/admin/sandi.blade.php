@extends('layouts.admin')
@section('judul', 'Ganti Username & Kata Sandi')
@section('konten')
<form method="post" action="{{ route('admin.sandi.ubah') }}" class="card card-body mini ms-0">
    @csrf @method('put')
    <div class="mb-3">
        <label class="form-label" for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', auth()->user()->username) }}" required minlength="3" maxlength="60" autocomplete="username">
        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label" for="sandi_lama">Kata sandi saat ini</label>
        <input type="password" id="sandi_lama" name="sandi_lama" class="form-control @error('sandi_lama') is-invalid @enderror" required autocomplete="current-password">
        @error('sandi_lama')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">Kata sandi baru <span class="text-muted small">(opsional, min. 8 karakter)</span></label>
        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengganti">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" autocomplete="new-password">
        @error('password_confirmation')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button class="btn btn-brand">Simpan</button>
</form>
@endsection
