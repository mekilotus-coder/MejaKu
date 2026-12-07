@extends('layouts.app')
@section('judul', 'Isi Data Pesanan')
@section('konten')
@php
    $tipe = old('tipe', session('meja_qr') ? 'di_tempat' : 'reservasi');
    $mejaDipilih = (int) old('meja_id', session('meja_qr'));
@endphp
<div class="container py-4">
    @include('pelanggan.langkah', ['aktif' => 2])
    <form method="post" action="{{ route('pesanan.simpan') }}" id="form-pesan" novalidate data-url-meja="{{ route('meja.tersedia') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card card-body mb-3">
                    <h2 class="h6 fw-bold">Jenis pesanan</h2>
                    <div class="row g-2">
                        @foreach (['reservasi' => ['calendar-check', 'Reservasi', 'Booking meja untuk nanti'], 'di_tempat' => ['shop', 'Makan di Tempat', 'Saya sudah ada di resto']] as $nilai => [$ikon, $label, $ket])
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="tipe" id="tipe-{{ $nilai }}" value="{{ $nilai }}" @checked($tipe === $nilai)>
                                <label class="btn btn-outline-brand w-100 h-100 py-3" for="tipe-{{ $nilai }}"><i class="bi bi-{{ $ikon }} fs-4 d-block"></i><strong>{{ $label }}</strong><small class="d-block">{{ $ket }}</small></label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card card-body mb-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="nama">Nama <span class="text-danger">*</span></label>
                            <input type="text" id="nama" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama') }}" required minlength="3" maxlength="60" autocomplete="name">
                            <div class="invalid-feedback">@error('nama'){{ $message }}@else Nama minimal 3 huruf. @enderror</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="no_wa">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input type="tel" id="no_wa" name="no_wa" class="form-control @error('no_wa') is-invalid @enderror" value="{{ old('no_wa') }}" required inputmode="numeric" pattern="08[0-9]{8,11}" maxlength="20" placeholder="08xxxxxxxxxx" autocomplete="tel">
                            <div class="invalid-feedback">@error('no_wa'){{ $message }}@else Awali dengan 08, isi 10 sampai 13 angka. @enderror</div>
                        </div>
                        <div class="col-6 col-md-4 isian-jadwal">
                            <label class="form-label" for="tanggal">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" id="tanggal" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror" value="{{ old('tanggal') }}" min="{{ today()->toDateString() }}" max="{{ today()->addDays(config('resto.maks_hari_reservasi'))->toDateString() }}" required>
                            <div class="invalid-feedback">@error('tanggal'){{ $message }}@else Pilih tanggal yang valid. @enderror</div>
                        </div>
                        <div class="col-6 col-md-4 isian-jadwal">
                            <label class="form-label" for="jam">Jam <span class="text-danger">*</span></label>
                            <input type="time" id="jam" name="jam" class="form-control @error('jam') is-invalid @enderror" value="{{ old('jam') }}" min="{{ config('resto.jam_buka') }}" max="{{ config('resto.jam_tutup') }}" required>
                            <div class="invalid-feedback">@error('jam'){{ $message }}@else Jam {{ config('resto.jam_buka') }} - {{ config('resto.jam_tutup') }}. @enderror</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="jumlah_tamu">Jumlah tamu <span class="text-danger">*</span></label>
                            <input type="number" id="jumlah_tamu" name="jumlah_tamu" class="form-control @error('jumlah_tamu') is-invalid @enderror" value="{{ old('jumlah_tamu', 2) }}" min="1" max="50" required>
                            <div class="invalid-feedback">@error('jumlah_tamu'){{ $message }}@else Isi jumlah tamu. @enderror</div>
                        </div>
                    </div>
                </div>

                <div class="card card-body mb-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <h2 class="h6 fw-bold mb-0">Pilih meja <span class="text-danger">*</span></h2>
                        <small id="info-meja" class="text-muted" aria-live="polite"></small>
                    </div>
                    <div class="row g-2">
                        @forelse ($meja as $m)
                            <div class="col-4 col-md-3">
                                <input type="radio" class="btn-check pilih-meja" name="meja_id" id="meja-{{ $m->id }}" value="{{ $m->id }}" data-kapasitas="{{ $m->kapasitas }}" @checked($mejaDipilih === $m->id) required>
                                <label class="btn btn-meja w-100" for="meja-{{ $m->id }}"><strong class="fs-5">{{ $m->nomor }}</strong><small class="d-block">{{ $m->kapasitas }} orang</small><small class="d-block text-truncate">{{ $m->lokasi }}</small><small class="d-block ket-meja fw-semibold"></small></label>
                            </div>
                        @empty
                            <p class="text-muted">Belum ada meja. Silakan hubungi kasir.</p>
                        @endforelse
                    </div>
                    @error('meja_id')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </div>

                <div class="card card-body">
                    <label class="form-label" for="catatan">Catatan (opsional)</label>
                    <textarea id="catatan" name="catatan" class="form-control" rows="2" maxlength="255" placeholder="Contoh: tidak pedas, es sedikit">{{ old('catatan') }}</textarea>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card ringkasan">
                    <div class="card-body">
                        <h2 class="h6 fw-bold">Ringkasan pesanan</h2>
                        @foreach ($baris as $b)
                            <div class="d-flex justify-content-between small py-1"><span>{{ $b->qty }} x {{ $b->menu->nama }}</span><span class="text-nowrap ms-2">{{ rupiah($b->subtotal) }}</span></div>
                        @endforeach
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span>{{ rupiah($total) }}</span></div>
                        <a href="{{ route('keranjang.index') }}" class="small">Ubah pesanan</a>
                        <div class="alert alert-warning small mt-3 mb-2">
                            <strong>Aturan resto:</strong> Maksimal menempati meja {{ config('resto.durasi_menit') / 60 }} jam dan toleransi keterlambatan {{ config('resto.toleransi_menit') }} menit. Pembayaran tunai atau QRIS di kasir.
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input @error('setuju') is-invalid @enderror" type="checkbox" name="setuju" value="1" id="setuju" required>
                            <label class="form-check-label small" for="setuju">Saya sudah membaca dan menyetujui aturan resto.</label>
                        </div>
                        <button type="submit" class="btn btn-brand btn-lg w-100">Kirim Pesanan</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
@push('scripts')
<script src="{{ asset('assets/js/pesan.js') }}?v=1"></script>
@endpush
