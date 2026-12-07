<?php

namespace App\Http\Controllers;

use App\Http\Requests\PesananRequest;
use App\Models\Meja;
use App\Models\Pesanan;
use App\Support\Keranjang;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    public function __construct(private Keranjang $keranjang) {}

    public function form()
    {
        $baris = $this->keranjang->baris();

        if ($baris->isEmpty()) {
            return redirect()->route('home')->with('peringatan', 'Keranjang masih kosong. Pilih menu terlebih dahulu.');
        }

        if (! session()->has('token_pesanan')) {
            session(['token_pesanan' => Str::random(32)]);
        }

        $mejaDiTempatAktif = Pesanan::aktif()
            ->where('tipe', 'di_tempat')
            ->pluck('meja_id')
            ->flip();

        $meja = Meja::orderBy('nomor')->get();
        $mejaPenuh = $meja->filter(fn (Meja $m) => $this->sedangPenuh($m) || isset($mejaDiTempatAktif[$m->id]))
            ->pluck('id')
            ->flip();

        return view('pelanggan.form', [
            'baris' => $baris,
            'total' => $baris->sum('subtotal'),
            'meja' => $meja,
            'mejaPenuh' => $mejaPenuh,
            'token' => session('token_pesanan'),
        ]);
    }

    /** Daftar meja beserta ketersediaannya untuk jadwal reservasi yang dipilih (dipanggil via AJAX). */
    public function mejaTersedia(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', 'date_format:H:i'],
        ]);

        $waktu = Carbon::createFromFormat('Y-m-d H:i', $data['tanggal'].' '.$data['jam']);

        $terpakai = Pesanan::bentrok($waktu)->pluck('meja_id')->flip();
        $mejaDiTempatAktif = Pesanan::aktif()
            ->where('tipe', 'di_tempat')
            ->pluck('meja_id')
            ->flip();

        return response()->json(Meja::orderBy('nomor')->get()->map(fn (Meja $m) => [
            'id' => $m->id,
            'kosong' => ! isset($terpakai[$m->id]) && ! isset($mejaDiTempatAktif[$m->id]) && ! $this->sedangPenuh($m),
        ]));
    }

    public function simpan(PesananRequest $request)
    {
        $token = session('token_pesanan');

        if (! $token || ! hash_equals($token, $request->validated('token'))) {
            return redirect()->route('cek.form')->with('peringatan', 'Formulir ini sudah pernah dikirim.');
        }

        $jumlahSebelum = count($this->keranjang->mentah());
        $baris = $this->keranjang->baris();

        if ($baris->isEmpty() || $baris->count() !== $jumlahSebelum) {
            return redirect()->route('keranjang.index')->with('peringatan', 'Isi keranjang berubah. Silakan periksa kembali.');
        }

        $waktu = $request->waktu();

        $pesanan = DB::transaction(function () use ($request, $baris, $waktu) {
            // kunci baris meja supaya dua orang tidak bisa memesan meja yang sama bersamaan
            $meja = Meja::lockForUpdate()->findOrFail($request->validated('meja_id'));

            if ($request->validated('jumlah_tamu') > $meja->kapasitas) {
                throw ValidationException::withMessages([
                    'jumlah_tamu' => "Meja {$meja->nomor} hanya untuk {$meja->kapasitas} orang.",
                ]);
            }

            if ($this->sedangPenuh($meja)
                || Pesanan::aktif()->where('tipe', 'di_tempat')->where('meja_id', $meja->id)->exists()
                || Pesanan::bentrok($waktu)->where('meja_id', $meja->id)->exists()) {
                throw ValidationException::withMessages([
                    'meja_id' => "Meja {$meja->nomor} sedang penuh atau sudah terisi pada jadwal tersebut. Pilih meja lain.",
                ]);
            }

            $pesanan = Pesanan::create([
                ...$request->safe()->only(['nama', 'no_wa', 'meja_id', 'jumlah_tamu', 'catatan']),
                'tipe' => 'reservasi',
                'kode' => Pesanan::buatKode(),
                'waktu' => $waktu,
                'total' => $baris->sum('subtotal'),
            ]);

            $pesanan->items()->createMany($baris->map(fn ($b) => [
                'menu_id' => $b->menu->id,
                'nama_menu' => $b->menu->nama,
                'harga' => $b->menu->harga,
                'qty' => $b->qty,
                'subtotal' => $b->subtotal,
            ])->all());

            return $pesanan;
        });

        $this->keranjang->kosongkan();
        session()->forget('token_pesanan');

        return redirect()->route('pesanan.status', $pesanan)->with('baru', $pesanan->kode);
    }

    public function formCek()
    {
        return view('pelanggan.cek');
    }

    public function cek(Request $request)
    {
        $kode = strtoupper(preg_replace('/\s+/', '', (string) $request->input('kode')));

        if ($kode !== '' && ! str_starts_with($kode, 'MJ-')) {
            $kode = 'MJ-'.preg_replace('/^MJ/', '', $kode);
        }

        $pesanan = Pesanan::where('kode', $kode)->first();

        if (! $pesanan) {
            return back()->withInput()->with('gagal', 'Kode booking tidak ditemukan. Periksa kembali kode Anda.');
        }

        return redirect()->route('pesanan.status', $pesanan);
    }

    public function status(Pesanan $pesanan)
    {
        return view('pelanggan.status', ['pesanan' => $pesanan->load('items', 'meja')]);
    }

    public function unggahBukti(Request $request, Pesanan $pesanan)
    {
        $request->validate(['bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        if (! in_array($pesanan->status, ['menunggu', 'diterima']) || $pesanan->pembayaran === 'lunas') {
            return back()->with('gagal', 'Bukti bayar tidak dapat diunggah untuk pesanan ini.');
        }

        $lama = $pesanan->bukti_bayar;
        $pesanan->update(['bukti_bayar' => $request->file('bukti')->store('bukti', 'local')]);

        if ($lama) {
            Storage::disk('local')->delete($lama);
        }

        return back()->with('sukses', 'Bukti bayar berhasil diunggah.');
    }

    public function batal(Pesanan $pesanan)
    {
        $berhasil = Pesanan::whereKey($pesanan->id)
            ->where('status', 'menunggu')
            ->where('pembayaran', 'belum_dibayar')
            ->update(['status' => 'dibatalkan', 'alasan' => 'Dibatalkan oleh pelanggan', 'selesai_pada' => now()]);

        return $berhasil
            ? back()->with('sukses', 'Pesanan berhasil dibatalkan.')
            : back()->with('gagal', 'Pesanan sudah diproses. Silakan hubungi kasir.');
    }

    /** Meja berstatus "Penuh" di kasir tidak dapat dipesan sampai kasir mengosongkannya. */
    private function sedangPenuh(Meja $meja): bool
    {
        return $meja->status === 'penuh';
    }
}
