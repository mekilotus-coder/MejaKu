<?php

namespace App\Http\Controllers;

use App\Http\Requests\MakanDiTempatRequest;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MakanDiTempatController extends Controller
{
    public function tampil(Meja $meja)
    {
        $kunciToken = "token_makan_ditempat.{$meja->id}";
        if (! session()->has($kunciToken)) {
            session([$kunciToken => Str::random(32)]);
        }

        return view('pelanggan.makan-di-tempat', [
            'meja' => $meja,
            'menus' => Menu::orderByDesc('tersedia')->orderBy('nama')->get()->groupBy('kategori'),
            'mejaTersedia' => ! $this->sedangTerisi($meja),
            'token' => session($kunciToken),
        ]);
    }

    public function simpan(MakanDiTempatRequest $request, Meja $meja)
    {
        $kunciToken = "token_makan_ditempat.{$meja->id}";
        $token = session($kunciToken);

        if (! $token || ! hash_equals($token, $request->validated('token'))) {
            return redirect()->route('cek.form')->with('peringatan', 'Formulir ini sudah pernah dikirim.');
        }

        $itemTerpilih = $request->itemTerpilih();
        $waktu = now()->startOfMinute();

        $pesanan = DB::transaction(function () use ($request, $meja, $itemTerpilih, $waktu) {
            $terkunci = Meja::lockForUpdate()->findOrFail($meja->id);

            if ($request->validated('jumlah_tamu') > $terkunci->kapasitas) {
                throw ValidationException::withMessages([
                    'jumlah_tamu' => "Meja {$terkunci->nomor} hanya untuk {$terkunci->kapasitas} orang.",
                ]);
            }

            if ($this->sedangTerisi($terkunci)) {
                throw ValidationException::withMessages([
                    'meja' => "Meja {$terkunci->nomor} sedang terisi. Silakan hubungi kasir.",
                ]);
            }

            $menus = Menu::whereIn('id', array_keys($itemTerpilih))
                ->where('tersedia', true)
                ->get()
                ->keyBy('id');

            if ($menus->count() !== count($itemTerpilih)) {
                throw ValidationException::withMessages([
                    'items' => 'Beberapa menu yang dipilih sudah habis atau tidak tersedia.',
                ]);
            }

            $baris = collect($itemTerpilih)->map(function (int $qty, int $menuId) use ($menus) {
                $menu = $menus[$menuId];

                return [
                    'menu_id' => $menu->id,
                    'nama_menu' => $menu->nama,
                    'harga' => $menu->harga,
                    'qty' => $qty,
                    'subtotal' => $menu->harga * $qty,
                ];
            })->values();

            $pesanan = Pesanan::create([
                ...$request->safe()->only(['nama', 'no_wa', 'jumlah_tamu', 'catatan']),
                'tipe' => 'di_tempat',
                'meja_id' => $terkunci->id,
                'kode' => Pesanan::buatKode(),
                'waktu' => $waktu,
                'total' => $baris->sum('subtotal'),
                'status' => 'menunggu',
                'pembayaran' => 'belum_dibayar',
            ]);

            $pesanan->items()->createMany($baris->all());

            return $pesanan;
        });

        session()->forget($kunciToken);

        return redirect()->route('pesanan.status', $pesanan)->with('baru', $pesanan->kode);
    }

    private function sedangTerisi(Meja $meja): bool
    {
        return $meja->status === 'penuh'
            || Pesanan::bentrok(now())->where('meja_id', $meja->id)->exists();
    }
}
