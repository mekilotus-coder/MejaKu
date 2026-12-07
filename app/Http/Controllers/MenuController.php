<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        // Tautan lama /?meja=A1 diarahkan ke halaman terpisah Makan di Tempat sesuai QR meja
        if ($request->filled('meja') && is_string($request->query('meja'))) {
            if ($meja = Meja::where('nomor', $request->query('meja'))->first()) {
                return redirect()->route('makan-ditempat.tampil', $meja->kode_qr);
            }
        }

        return view('pelanggan.menu', [
            'menus' => Menu::orderByDesc('tersedia')->orderBy('nama')->get()->groupBy('kategori'),
        ]);
    }
}
