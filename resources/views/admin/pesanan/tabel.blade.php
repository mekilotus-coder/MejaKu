<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 tabel-kartu">
        <thead><tr><th>Kode &amp; Jenis</th><th>Pelanggan</th><th>Pesanan</th><th>Jadwal</th><th>Meja</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @forelse ($daftar as $pesanan)
                <tr>
                    <td data-label="Kode">
                        <strong>{{ $pesanan->kode }}</strong>
                        <div class="mt-1">
                            <span class="badge {{ $pesanan->tipe === 'di_tempat' ? 'text-bg-info' : 'text-bg-light border text-dark' }}">
                                {{ $pesanan->tipe_label }}
                            </span>
                        </div>
                    </td>
                    <td data-label="Pelanggan">
                        <strong>{{ $pesanan->nama }}</strong>
                        @if ($pesanan->no_wa)
                            <div class="small text-muted">{{ $pesanan->no_wa }}</div>
                        @endif
                    </td>
                    <td data-label="Pesanan">
                        <div class="small">
                            {{ $pesanan->items->map(fn ($i) => $i->qty.'x '.$i->nama_menu)->implode(', ') }}
                        </div>
                        @if ($pesanan->catatan)
                            <div class="small text-muted">Catatan: {{ $pesanan->catatan }}</div>
                        @endif
                    </td>
                    <td data-label="Jadwal">
                        {{ $pesanan->waktu->format('d/m/Y H:i') }}
                        @if ($pesanan->terlambat)
                            <div><span class="badge text-bg-danger">Lewat toleransi</span></div>
                        @endif
                    </td>
                    <td data-label="Meja">
                        <strong>{{ $pesanan->meja->nomor }}</strong>
                        @if ($pesanan->jumlah_tamu)
                            <div class="small text-muted">{{ $pesanan->jumlah_tamu }} tamu</div>
                        @endif
                    </td>
                    <td data-label="Total" class="text-nowrap">{{ rupiah($pesanan->total) }}</td>
                    <td data-label="Status">@include('partials.lencana')</td>
                    <td class="text-end"><a href="{{ route('admin.pesanan.detail', $pesanan) }}" class="btn btn-sm btn-brand">Proses</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pesanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
