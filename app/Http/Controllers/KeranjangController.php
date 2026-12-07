<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Support\Keranjang;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    public function __construct(private Keranjang $keranjang) {}

    public function index()
    {
        $baris = $this->keranjang->baris();

        return view('pelanggan.keranjang', ['baris' => $baris, 'total' => $baris->sum('subtotal')]);
    }

    public function tambah(Request $request, Menu $menu)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:1', 'max:'.config('resto.maks_qty')]]);

        if (! $menu->tersedia) {
            return $this->jawab($request, false, 'Maaf, menu ini sedang habis.');
        }

        $this->keranjang->tambah($menu->id, (int) $data['qty']);

        return $this->jawab($request, true, $menu->nama.' masuk ke keranjang.');
    }

    public function ubah(Request $request, int $menuId)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:0', 'max:'.config('resto.maks_qty')]]);

        if (isset($this->keranjang->mentah()[$menuId])) {
            $this->keranjang->atur($menuId, (int) $data['qty']);
        }

        return back();
    }

    public function hapus(int $menuId)
    {
        $this->keranjang->atur($menuId, 0);

        return back()->with('sukses', 'Menu dihapus dari keranjang.');
    }

    private function jawab(Request $request, bool $berhasil, string $pesan)
    {
        if ($request->expectsJson()) {
            return response()->json(
                ['pesan' => $pesan, 'jumlah' => $this->keranjang->jumlah()],
                $berhasil ? 200 : 422
            );
        }

        return back()->with($berhasil ? 'sukses' : 'gagal', $pesan);
    }
}
