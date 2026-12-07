<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Meja;
use App\Models\Pesanan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'in:'.implode(',', array_keys(Pesanan::STATUS))],
            'pembayaran' => ['nullable', 'in:belum_dibayar,lunas'],
            'tipe' => ['nullable', 'in:'.implode(',', array_keys(Pesanan::TIPE))],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $pesanan = Pesanan::with('meja', 'items')
            ->when($filter['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('kode', 'like', "%{$v}%")->orWhere('nama', 'like', "%{$v}%")->orWhere('no_wa', 'like', "%{$v}%")))
            ->when($filter['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filter['pembayaran'] ?? null, fn ($q, $v) => $q->where('pembayaran', $v))
            ->when($filter['tipe'] ?? null, fn ($q, $v) => $q->where('tipe', $v))
            ->when($filter['tanggal'] ?? null, fn ($q, $v) => $q->whereDate('waktu', $v))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pesanan.index', compact('pesanan', 'filter'));
    }

    public function detail(Pesanan $pesanan)
    {
        return view('admin.pesanan.detail', ['pesanan' => $pesanan->load('items', 'meja')]);
    }

    public function terima(Pesanan $pesanan)
    {
        return $this->proses($pesanan, function (Pesanan $p, Meja $meja) {
            if ($p->status !== 'menunggu') {
                return 'Pesanan ini sudah diproses sebelumnya.';
            }

            $data = ['status' => 'diterima'];

            // makan di tempat: tamu sudah duduk, meja langsung penuh
            if ($p->tipe === 'di_tempat') {
                if ($meja->status === 'penuh') {
                    return "Meja {$meja->nomor} masih penuh. Kosongkan meja terlebih dahulu.";
                }
                $data['duduk_pada'] = now();
                $meja->update(['status' => 'penuh']);
            }

            $p->update($data);
        }, 'Pesanan diterima.');
    }

    public function tolak(Request $request, Pesanan $pesanan)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:255']]);

        return $this->proses($pesanan, function (Pesanan $p) use ($data) {
            if ($p->status !== 'menunggu') {
                return 'Pesanan ini sudah diproses sebelumnya.';
            }
            if ($p->pembayaran === 'lunas') {
                return 'Pesanan yang sudah lunas tidak dapat ditolak.';
            }
            $p->update(['status' => 'ditolak', 'alasan' => $data['alasan'], 'selesai_pada' => now()]);
        }, 'Pesanan ditolak.');
    }

    public function datang(Pesanan $pesanan)
    {
        return $this->proses($pesanan, function (Pesanan $p, Meja $meja) {
            if ($p->status !== 'diterima' || $p->duduk_pada) {
                return 'Status pesanan tidak sesuai.';
            }
            if ($meja->status === 'penuh') {
                return "Meja {$meja->nomor} masih penuh. Kosongkan meja terlebih dahulu.";
            }
            if (! $p->waktu->isToday()) {
                return 'Reservasi ini bukan untuk hari ini.';
            }
            $p->update(['duduk_pada' => now()]);
            $meja->update(['status' => 'penuh']);
        }, 'Tamu sudah datang, meja ditandai penuh.');
    }

    public function lunas(Request $request, Pesanan $pesanan)
    {
        $request->merge(['uang_diterima' => preg_replace('/\D+/', '', (string) $request->input('uang_diterima')) ?: null]);
        $data = $request->validate([
            'metode_bayar' => ['required', 'in:tunai,qris'],
            'uang_diterima' => ['required_if:metode_bayar,tunai', 'nullable', 'integer', 'max:100000000'],
        ]);

        return $this->proses($pesanan, function (Pesanan $p) use ($data) {
            if ($p->status !== 'diterima') {
                return 'Hanya pesanan yang diterima yang dapat dibayar.';
            }
            if ($p->pembayaran === 'lunas') {
                return 'Pesanan ini sudah lunas.';
            }

            $uang = $data['metode_bayar'] === 'tunai' ? (int) $data['uang_diterima'] : $p->total;

            if ($uang < $p->total) {
                return 'Uang yang diterima kurang dari total tagihan.';
            }

            $p->update([
                'pembayaran' => 'lunas',
                'metode_bayar' => $data['metode_bayar'],
                'uang_diterima' => $uang,
                'dibayar_pada' => now(),
            ]);
        }, 'Pembayaran dicatat. Pesanan lunas.');
    }

    public function selesai(Pesanan $pesanan)
    {
        return $this->proses($pesanan, function (Pesanan $p, Meja $meja) {
            if ($p->status !== 'diterima' || $p->pembayaran !== 'lunas') {
                return 'Pesanan harus diterima dan lunas sebelum diselesaikan.';
            }
            $sedangDuduk = (bool) $p->duduk_pada;
            $p->update(['status' => 'selesai', 'selesai_pada' => now()]);

            if ($sedangDuduk && ! $meja->pesananDuduk()->exists()) {
                $meja->update(['status' => 'tersedia']);
            }
        }, 'Pesanan selesai.');
    }

    public function batalkan(Request $request, Pesanan $pesanan)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:255']]);

        return $this->proses($pesanan, function (Pesanan $p, Meja $meja) use ($data) {
            if ($p->status !== 'diterima') {
                return 'Hanya pesanan yang diterima yang dapat dibatalkan.';
            }
            if ($p->pembayaran === 'lunas') {
                return 'Pesanan yang sudah lunas tidak dapat dibatalkan.';
            }
            $sedangDuduk = (bool) $p->duduk_pada;
            $p->update(['status' => 'dibatalkan', 'alasan' => $data['alasan'], 'selesai_pada' => now()]);

            if ($sedangDuduk && ! $meja->pesananDuduk()->exists()) {
                $meja->update(['status' => 'tersedia']);
            }
        }, 'Pesanan dibatalkan.');
    }

    public function bukti(Pesanan $pesanan)
    {
        if (! $pesanan->bukti_bayar) {
            abort(404);
        }

        if (Storage::disk('local')->exists($pesanan->bukti_bayar)) {
            return Storage::disk('local')->response($pesanan->bukti_bayar);
        }

        $basePath = realpath((string) config('resto.pelanggan_storage_path'));
        $filePath = $basePath ? realpath($basePath.DIRECTORY_SEPARATOR.$pesanan->bukti_bayar) : false;

        abort_unless($basePath && $filePath && str_starts_with($filePath, $basePath.DIRECTORY_SEPARATOR) && is_file($filePath), 404);

        return response()->file($filePath);
    }

    public function struk(Pesanan $pesanan)
    {
        return view('admin.pesanan.struk', ['pesanan' => $pesanan->load('items', 'meja')]);
    }

    /**
     * Jalankan perubahan status di dalam transaksi dengan data terbaru yang dikunci,
     * sehingga klik ganda atau dua kasir sekaligus tidak merusak data.
     */
    private function proses(Pesanan $pesanan, Closure $aksi, string $pesanSukses)
    {
        $galat = DB::transaction(function () use ($pesanan, $aksi) {
            $meja = Meja::lockForUpdate()->findOrFail($pesanan->meja_id);
            $terbaru = Pesanan::lockForUpdate()->findOrFail($pesanan->id);

            return $aksi($terbaru, $meja);
        });

        return $galat ? back()->with('gagal', $galat) : back()->with('sukses', $pesanSukses);
    }
}
