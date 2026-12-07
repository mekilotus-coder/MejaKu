@extends('layouts.app')
@section('judul', 'Makan di Tempat - Meja '.$meja->nomor)
@section('konten')
<section class="hero py-3">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-light text-dark"><i class="bi bi-qr-code-scan me-1"></i>Makan di Tempat</span>
                    <span class="badge {{ $mejaTersedia ? 'text-bg-success' : 'text-bg-danger' }}">{{ $mejaTersedia ? 'Tersedia' : 'Sedang Terisi' }}</span>
                </div>
                <h1 class="h4 fw-bold mb-0">Meja {{ $meja->nomor }}</h1>
                <div class="small opacity-75">
                    Maks {{ $meja->kapasitas }} tamu
                    @if ($meja->lokasi) &bull; {{ $meja->lokasi }} @endif
                    &bull; <code>{{ $meja->kode_qr }}</code>
                </div>
            </div>
            <a href="{{ route('cek.form') }}" class="btn btn-outline-light btn-sm">Cek Pesanan</a>
        </div>
    </div>
</section>

<div class="container py-3 py-md-4">
    @if (! $mejaTersedia)
        <div class="alert alert-warning mb-3">
            <strong>Meja {{ $meja->nomor }} sedang terisi atau menunggu konfirmasi.</strong>
            Jika Anda baru duduk di meja ini, silakan hubungi kasir untuk mengosongkan meja terlebih dahulu.
        </div>
    @endif

    @error('meja')
        <div class="alert alert-danger mb-3">{{ $message }}</div>
    @enderror

    <form method="post" action="{{ route('makan-ditempat.simpan', $meja->kode_qr) }}" id="form-makan-ditempat" data-meja="{{ $meja->nomor }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="dinein-layout">
            {{-- 1. Data Tamu (Nama, Nomor WhatsApp, Jumlah Tamu) --}}
            <div class="dinein-tamu">
                <div class="card card-body">
                    <h2 class="h6 fw-bold mb-2"><i class="bi bi-person-lines-fill me-1 text-brand"></i>Data Tamu (Meja {{ $meja->nomor }})</h2>
                    <div class="row g-2 g-md-3">
                        <div class="col-12 col-md-5">
                            <label class="form-label small mb-1" for="nama">Nama <span class="text-danger">*</span></label>
                            <input type="text" id="nama" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama') }}" required minlength="3" maxlength="60" placeholder="Nama pemesan" autocomplete="name">
                            <div class="invalid-feedback">@error('nama'){{ $message }}@else Nama minimal 3 huruf. @enderror</div>
                        </div>
                        <div class="col-7 col-md-4">
                            <label class="form-label small mb-1" for="no_wa">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input type="tel" id="no_wa" name="no_wa" class="form-control @error('no_wa') is-invalid @enderror" value="{{ old('no_wa') }}" required inputmode="numeric" pattern="08[0-9]{8,11}" maxlength="20" placeholder="08xxxxxxxxxx" autocomplete="tel">
                            <div class="invalid-feedback">@error('no_wa'){{ $message }}@else Awali dengan 08, 10-13 angka. @enderror</div>
                        </div>
                        <div class="col-5 col-md-3">
                            <label class="form-label small mb-1" for="jumlah_tamu">Jumlah tamu <span class="text-danger">*</span></label>
                            <input type="number" id="jumlah_tamu" name="jumlah_tamu" class="form-control @error('jumlah_tamu') is-invalid @enderror" value="{{ old('jumlah_tamu', min(2, $meja->kapasitas)) }}" min="1" max="{{ $meja->kapasitas }}" required>
                            <div class="invalid-feedback">@error('jumlah_tamu'){{ $message }}@else Maksimal {{ $meja->kapasitas }} tamu. @enderror</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Keranjang Pesanan (tambah, kurangi, hapus pesanan + catatan opsional) --}}
            <div class="dinein-keranjang">
                <div class="card" id="ringkasan-pesanan">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h6 fw-bold mb-0"><i class="bi bi-bag me-1 text-brand"></i>Keranjang Pesanan</h2>
                            <div class="d-flex align-items-center gap-2">
                                <span id="badge-dinein" class="badge text-bg-dark">0 item</span>
                                <button type="button" id="btn-kosongkan-keranjang" class="btn btn-link btn-sm text-danger p-0 text-decoration-none d-none">Hapus semua</button>
                            </div>
                        </div>

                        <div id="daftar-pilihan" class="small text-muted mb-2">Keranjang masih kosong. Pilih menu di bawah untuk menambahkan.</div>

                        <hr class="my-2">
                        <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                            <span>Total</span>
                            <span id="total-pesanan">Rp 0</span>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold" for="catatan">Catatan (opsional)</label>
                            <textarea id="catatan" name="catatan" class="form-control form-control-sm" rows="2" maxlength="255" placeholder="Contoh: tidak pedas, es sedikit">{{ old('catatan') }}</textarea>
                        </div>

                        <div class="alert alert-warning small py-2 mb-2">
                            <strong>Aturan resto:</strong> Pembayaran tunai atau QRIS di kasir setelah makan. Maksimal menempati meja {{ config('resto.durasi_menit') / 60 }} jam.
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input @error('setuju') is-invalid @enderror" type="checkbox" name="setuju" value="1" id="setuju" @checked(old('setuju')) required>
                            <label class="form-check-label small" for="setuju">Saya sudah membaca dan menyetujui aturan resto.</label>
                        </div>
                        <button type="submit" class="btn btn-brand btn-lg w-100" @disabled(! $mejaTersedia)>Kirim Pesanan</button>
                    </div>
                </div>
            </div>

            {{-- 3. Daftar Menu --}}
            <div class="dinein-menu" id="daftar-menu">
                <div class="d-flex flex-column flex-md-row gap-2 justify-content-between mb-3">
                    <div class="btn-group" role="group" aria-label="Filter kategori">
                        <button type="button" class="btn btn-outline-brand active" data-kategori="semua">Semua</button>
                        @foreach (\App\Models\Menu::KATEGORI as $kunci => $label)
                            <button type="button" class="btn btn-outline-brand" data-kategori="{{ $kunci }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <input type="search" id="cari-menu" class="form-control cari" placeholder="Cari menu..." aria-label="Cari menu">
                </div>

                @error('items')
                    <div class="alert alert-danger py-2 small">{{ $message }}</div>
                @enderror

                @foreach (\App\Models\Menu::KATEGORI as $kunci => $label)
                    <section class="bagian-menu mb-4" data-bagian="{{ $kunci }}">
                        <h2 class="h5 fw-bold mb-3">{{ $label }}</h2>
                        <div class="row g-3">
                            @forelse ($menus->get($kunci, []) as $menu)
                                @php($qtyAwal = max(0, (int) old('items.'.$menu->id, 0)))
                                <div class="col-6 col-md-4 item-menu" data-nama="{{ mb_strtolower($menu->nama) }}">
                                    <div class="card h-100 kartu-menu {{ $menu->tersedia ? '' : 'habis' }}">
                                        <img src="{{ $menu->gambar_url }}" class="card-img-top foto-menu" alt="{{ $menu->nama }}" loading="lazy">
                                        <div class="card-body d-flex flex-column p-2 p-md-3">
                                            <h3 class="h6 fw-bold mb-1">{{ $menu->nama }}</h3>
                                            <p class="small text-muted flex-grow-1 mb-2">{{ $menu->deskripsi }}</p>
                                            <div class="fw-bold text-brand mb-2">{{ rupiah($menu->harga) }}</div>
                                            @if ($menu->tersedia)
                                                <div class="input-group input-group-sm kontrol-menu">
                                                    <button type="button" class="btn btn-outline-secondary btn-kurang-menu" aria-label="Kurangi {{ $menu->nama }}">-</button>
                                                    <input type="number" name="items[{{ $menu->id }}]" class="form-control text-center input-qty-menu" value="{{ $qtyAwal }}" min="0" max="{{ config('resto.maks_qty') }}" data-id="{{ $menu->id }}" data-nama="{{ $menu->nama }}" data-harga="{{ $menu->harga }}" aria-label="Jumlah {{ $menu->nama }}">
                                                    <button type="button" class="btn btn-brand btn-tambah-menu" aria-label="Tambah {{ $menu->nama }}">+</button>
                                                </div>
                                            @else
                                                <button type="button" class="btn btn-secondary btn-sm w-100" disabled>Habis</button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted">Belum ada menu.</p>
                            @endforelse
                        </div>
                    </section>
                @endforeach
                <p id="menu-kosong" class="text-center text-muted py-5 d-none">Menu yang dicari tidak ditemukan.</p>
            </div>
        </div>
    </form>
</div>

<a href="#ringkasan-pesanan" id="bar-dinein" class="btn btn-brand shadow-lg bar-keranjang d-lg-none d-none">
    <i class="bi bi-bag-check me-2"></i><span id="bar-dinein-teks">0 item • Rp 0</span> — Lihat Keranjang
</a>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/makan-di-tempat.js') }}?v=2"></script>
@endpush
