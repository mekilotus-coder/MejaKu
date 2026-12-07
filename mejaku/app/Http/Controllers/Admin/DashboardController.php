<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Meja;
use App\Models\Pesanan;

class DashboardController extends Controller
{
    public function index()
    {
        $menunggu = Pesanan::with('meja', 'items')
            ->where('status', 'menunggu')
            ->orderBy('waktu')
            ->get();

        return view('admin.dashboard', [
            'penjualanHariIni' => Pesanan::where('pembayaran', 'lunas')->whereDate('dibayar_pada', today())->sum('total'),
            'jumlahMenunggu' => $menunggu->count(),
            'jumlahBelumBayar' => Pesanan::where('status', 'diterima')->where('pembayaran', 'belum_dibayar')->count(),
            'meja' => Meja::with('pesananDuduk')->orderBy('nomor')->get(),
            'menungguDiTempat' => $menunggu->where('tipe', 'di_tempat')->values(),
            'menungguReservasi' => $menunggu->where('tipe', 'reservasi')->values(),
            'berjalan' => Pesanan::with('meja', 'items')->where('status', 'diterima')->where('waktu', '<', today()->addDays(2))->orderBy('waktu')->get(),
        ]);
    }

    public function cekBaru()
    {
        return response()->json([
            'id' => (int) Pesanan::max('id'),
            'menunggu' => Pesanan::where('status', 'menunggu')->count(),
        ]);
    }
}
