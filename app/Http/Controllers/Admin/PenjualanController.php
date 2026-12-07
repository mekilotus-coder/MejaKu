<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\PesananItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PenjualanController extends Controller
{
    public function index(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $transaksi = $this->query($dari, $sampai)->with('meja')->orderByDesc('dibayar_pada')->get();

        $terlaris = PesananItem::query()
            ->selectRaw('nama_menu, SUM(qty) as jumlah, SUM(subtotal) as total')
            ->whereIn('pesanan_id', $this->query($dari, $sampai)->select('id'))
            ->groupBy('nama_menu')->orderByDesc('jumlah')->limit(10)->get();

        return view('admin.penjualan', [
            'dari' => $dari,
            'sampai' => $sampai,
            'transaksi' => $transaksi,
            'terlaris' => $terlaris,
            'total' => $transaksi->sum('total'),
            'tunai' => $transaksi->where('metode_bayar', 'tunai')->sum('total'),
            'qris' => $transaksi->where('metode_bayar', 'qris')->sum('total'),
            'harian' => $transaksi->groupBy(fn ($p) => $p->dibayar_pada->format('Y-m-d'))->map->sum('total')->sortKeys(),
        ]);
    }

    public function ekspor(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);

        return response()->streamDownload(function () use ($dari, $sampai) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar rapi di Excel
            fputcsv($out, ['Tanggal Bayar', 'Kode', 'Nama', 'Tipe', 'Meja', 'Metode', 'Total'], ';', '"', '');

            foreach ($this->query($dari, $sampai)->with('meja')->orderBy('dibayar_pada')->cursor() as $p) {
                $nama = preg_match('/^[=+\-@]/', $p->nama) ? "'".$p->nama : $p->nama;
                fputcsv($out, [
                    $p->dibayar_pada->format('Y-m-d H:i'), $p->kode, $nama, $p->tipe_label,
                    $p->meja->nomor, strtoupper($p->metode_bayar), $p->total,
                ], ';', '"', '');
            }
            fclose($out);
        }, "penjualan_{$dari->format('Ymd')}_{$sampai->format('Ymd')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Carbon $dari, Carbon $sampai)
    {
        return Pesanan::where('pembayaran', 'lunas')
            ->whereBetween('dibayar_pada', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()]);
    }

    private function periode(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);

        $dari = Carbon::parse($data['dari'] ?? now()->startOfMonth());
        $sampai = Carbon::parse($data['sampai'] ?? today());

        return [$dari, $sampai->lt($dari) ? $dari->copy() : $sampai];
    }
}
