<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 tabel-kartu">
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Jadwal</th><th>Meja</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @forelse ($daftar as $pesanan)
                <tr>
                    <td data-label="Kode"><strong>{{ $pesanan->kode }}</strong><div class="small text-muted">{{ $pesanan->tipe_label }}</div></td>
                    <td data-label="Pelanggan">{{ $pesanan->nama }}<div class="small text-muted">{{ $pesanan->no_wa }}</div></td>
                    <td data-label="Jadwal">{{ $pesanan->waktu->format('d/m/Y H:i') }}@if ($pesanan->terlambat)<div><span class="badge text-bg-danger">Lewat toleransi</span></div>@endif</td>
                    <td data-label="Meja">{{ $pesanan->meja->nomor }}</td>
                    <td data-label="Total" class="text-nowrap">{{ rupiah($pesanan->total) }}</td>
                    <td data-label="Status">@include('partials.lencana')</td>
                    <td class="text-end"><a href="{{ route('admin.pesanan.detail', $pesanan) }}" class="btn btn-sm btn-brand">Proses</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pesanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
