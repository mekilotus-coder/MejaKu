<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        // QR di meja bisa diarahkan ke /?meja=A1 agar meja terpilih otomatis
        if ($request->filled('meja') && is_string($request->query('meja'))) {
            if ($meja = Meja::where('nomor', $request->query('meja'))->first()) {
                session(['meja_qr' => $meja->id]);
            }
        }

        return view('pelanggan.menu', [
            'menus' => Menu::orderByDesc('tersedia')->orderBy('nama')->get()->groupBy('kategori'),
        ]);
    }
}
