<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Meja;
use App\Models\Pesanan;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'penjualanHariIni' => Pesanan::where('pembayaran', 'lunas')->whereDate('dibayar_pada', today())->sum('total'),
            'jumlahMenunggu' => Pesanan::where('status', 'menunggu')->count(),
            'jumlahBelumBayar' => Pesanan::where('status', 'diterima')->where('pembayaran', 'belum_dibayar')->count(),
            'meja' => Meja::with('pesananDuduk')->orderBy('nomor')->get(),
            'menunggu' => Pesanan::with('meja')->where('status', 'menunggu')->orderBy('waktu')->get(),
            'berjalan' => Pesanan::with('meja')->where('status', 'diterima')->where('waktu', '<', today()->addDays(2))->orderBy('waktu')->get(),
            'idTerakhir' => (int) Pesanan::max('id'),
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
