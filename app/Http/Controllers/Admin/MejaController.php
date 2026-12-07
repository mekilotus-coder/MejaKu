<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Meja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MejaController extends Controller
{
    public function index()
    {
        return view('admin.meja.index', ['meja' => Meja::withCount('pesanan')->orderBy('nomor')->get()]);
    }

    public function create()
    {
        return view('admin.meja.form', ['meja' => new Meja]);
    }

    public function store(Request $request)
    {
        Meja::create($this->validasi($request));

        return redirect()->route('admin.meja.index')->with('sukses', 'Meja berhasil ditambahkan.');
    }

    public function edit(Meja $meja)
    {
        return view('admin.meja.form', compact('meja'));
    }

    public function update(Request $request, Meja $meja)
    {
        $meja->update($this->validasi($request, $meja));

        return redirect()->route('admin.meja.index')->with('sukses', 'Meja berhasil diperbarui.');
    }

    public function destroy(Meja $meja)
    {
        if ($meja->pesanan()->exists()) {
            return back()->with('gagal', 'Meja yang sudah memiliki riwayat pesanan tidak dapat dihapus.');
        }

        $meja->delete();

        return back()->with('sukses', 'Meja dihapus.');
    }

    public function barcode(Meja $meja)
    {
        return view('admin.meja.barcode', compact('meja'));
    }

    public function cetakSemua()
    {
        return view('admin.meja.cetak-semua', ['meja' => Meja::orderBy('nomor')->get()]);
    }

    public function unduhBarcode(Meja $meja)
    {
        return response($meja->svgQr(400), 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="barcode-meja-'.$meja->nomor.'.svg"',
        ]);
    }

    public function resetQr(Meja $meja)
    {
        $meja->update(['kode_qr' => Meja::buatKodeQr()]);

        return back()->with('sukses', "Barcode meja {$meja->nomor} berhasil dibuat ulang.");
    }

    public function penuhkan(Meja $meja)
    {
        $meja->update(['status' => 'penuh']);

        return back()->with('sukses', "Meja {$meja->nomor} ditandai penuh.");
    }

    public function kosongkan(Meja $meja)
    {
        $galat = DB::transaction(function () use ($meja) {
            $terkunci = Meja::lockForUpdate()->findOrFail($meja->id);
            $duduk = $terkunci->pesananDuduk()->get();

            if ($duduk->contains('pembayaran', 'belum_dibayar')) {
                return "Meja {$meja->nomor} masih memiliki tagihan belum dibayar. Tandai lunas atau batalkan pesanannya dahulu.";
            }

            $duduk->each->update(['status' => 'selesai', 'selesai_pada' => now()]);
            $terkunci->update(['status' => 'tersedia']);
        });

        return $galat ? back()->with('gagal', $galat) : back()->with('sukses', "Meja {$meja->nomor} sudah tersedia.");
    }

    private function validasi(Request $request, ?Meja $meja = null): array
    {
        $request->merge(['nomor' => strtoupper(trim((string) $request->input('nomor')))]);

        return $request->validate([
            'nomor' => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('meja')->ignore($meja)],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:50'],
            'lokasi' => ['nullable', 'string', 'max:50'],
        ]);
    }
}
