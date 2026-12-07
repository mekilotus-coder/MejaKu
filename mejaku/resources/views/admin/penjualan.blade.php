@extends('layouts.admin')
@section('judul', 'Laporan Penjualan')
@section('aksi')
    <a href="{{ route('admin.penjualan.ekspor', ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]) }}" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Unduh CSV</a>
    <button type="button" class="btn btn-sm btn-outline-dark" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
@endsection
@section('konten')
<form method="get" class="card card-body mb-3 d-print-none">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-4"><label class="form-label small" for="dari">Dari</label><input type="date" id="dari" name="dari" class="form-control" value="{{ $dari->toDateString() }}" max="{{ today()->toDateString() }}"></div>
        <div class="col-6 col-md-4"><label class="form-label small" for="sampai">Sampai</label><input type="date" id="sampai" name="sampai" class="form-control" value="{{ $sampai->toDateString() }}"></div>
        <div class="col-12 col-md-4"><button class="btn btn-brand w-100">Tampilkan</button></div>
    </div>
</form>
<p class="d-none d-print-block">Periode {{ $dari->format('d/m/Y') }} - {{ $sampai->format('d/m/Y') }}</p>
<div class="row g-3 mb-3">
    @foreach ([['Total penjualan', rupiah($total)], ['Jumlah transaksi', $transaksi->count()], ['Tunai', rupiah($tunai)], ['QRIS', rupiah($qris)]] as [$label, $nilai])
        <div class="col-6 col-xl-3"><div class="card card-body h-100"><div class="small text-muted">{{ $label }}</div><div class="fs-5 fw-bold">{{ $nilai }}</div></div></div>
    @endforeach
</div>
<div class="row g-3 mb-3">
    <div class="col-xl-6"><div class="card h-100"><div class="card-header bg-white fw-bold">Penjualan per hari</div><div class="card-body">
        @forelse ($harian as $tgl => $jumlah)
            <div class="d-flex align-items-center gap-2 mb-2 small"><span class="label-hari">{{ \Illuminate\Support\Carbon::parse($tgl)->format('d/m') }}</span><div class="progress flex-grow-1"><div class="progress-bar bg-brand" style="width: {{ round($jumlah / max($harian->max(), 1) * 100) }}%"></div></div><span class="nilai-hari">{{ rupiah($jumlah) }}</span></div>
        @empty
            <p class="text-muted mb-0">Belum ada penjualan.</p>
        @endforelse
    </div></div></div>
    <div class="col-xl-6"><div class="card h-100"><div class="card-header bg-white fw-bold">Menu terlaris</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Menu</th><th class="text-center">Terjual</th><th class="text-end">Total</th></tr></thead><tbody>
        @forelse ($terlaris as $t)<tr><td>{{ $t->nama_menu }}</td><td class="text-center">{{ $t->jumlah }}</td><td class="text-end text-nowrap">{{ rupiah($t->total) }}</td></tr>
        @empty<tr><td colspan="3" class="text-muted text-center">Belum ada data.</td></tr>@endforelse
    </tbody></table></div></div></div>
</div>
<div class="card"><div class="card-header bg-white fw-bold">Transaksi lunas</div><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Dibayar</th><th>Kode</th><th>Pelanggan</th><th>Meja</th><th>Metode</th><th class="text-end">Total</th></tr></thead><tbody>
    @forelse ($transaksi as $p)<tr><td class="text-nowrap">{{ $p->dibayar_pada->format('d/m/Y H:i') }}</td><td class="text-nowrap"><a href="{{ route('admin.pesanan.detail', $p) }}">{{ $p->kode }}</a></td><td>{{ $p->nama }}</td><td>{{ $p->meja->nomor }}</td><td>{{ strtoupper($p->metode_bayar) }}</td><td class="text-end text-nowrap">{{ rupiah($p->total) }}</td></tr>
    @empty<tr><td colspan="6" class="text-muted text-center py-4">Belum ada transaksi pada periode ini.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
