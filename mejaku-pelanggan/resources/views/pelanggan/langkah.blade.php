<ol class="langkah">
    @foreach (['Keranjang', 'Isi Data', 'Kode Booking'] as $i => $nama)
        <li class="{{ $aktif >= $i + 1 ? 'aktif' : '' }}"><span>{{ $i + 1 }}</span>{{ $nama }}</li>
    @endforeach
</ol>
