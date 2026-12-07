<table class="table table-sm align-middle mb-0">
    <thead><tr><th>Menu</th><th class="text-center">Jml</th><th class="text-end">Subtotal</th></tr></thead>
    <tbody>
        @foreach ($pesanan->items as $item)
            <tr><td>{{ $item->nama_menu }}<div class="small text-muted">{{ rupiah($item->harga) }}</div></td><td class="text-center">{{ $item->qty }}</td><td class="text-end text-nowrap">{{ rupiah($item->subtotal) }}</td></tr>
        @endforeach
    </tbody>
    <tfoot><tr class="fs-5"><th colspan="2">Total</th><th class="text-end text-nowrap">{{ rupiah($pesanan->total) }}</th></tr></tfoot>
</table>
