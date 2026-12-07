<span class="badge text-bg-{{ $pesanan->status_warna }}">{{ $pesanan->status_label }}</span>
<span class="badge text-bg-{{ $pesanan->pembayaran === 'lunas' ? 'success' : 'light border' }}">{{ $pesanan->pembayaran === 'lunas' ? 'Lunas' : 'Belum Dibayar' }}</span>
