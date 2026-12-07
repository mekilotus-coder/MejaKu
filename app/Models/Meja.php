<?php

namespace App\Models;

use App\Support\QrCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meja extends Model
{
    protected $table = 'meja';

    protected $fillable = ['nomor', 'kode_qr', 'kapasitas', 'lokasi', 'status'];

    protected static function booted(): void
    {
        static::creating(function (Meja $meja) {
            if (! $meja->kode_qr) {
                $meja->kode_qr = self::buatKodeQr();
            }
        });
    }

    protected function casts(): array
    {
        return ['kapasitas' => 'integer'];
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }

    /** Pesanan yang tamunya sedang duduk di meja ini. */
    public function pesananDuduk(): HasMany
    {
        return $this->pesanan()->where('status', 'diterima')->whereNotNull('duduk_pada');
    }

    public function tautanQr(?string $baseUrl = null): string
    {
        $path = route('makan-ditempat.tampil', $this->kode_qr, false);

        return rtrim(self::dasarUrlQr($baseUrl), '/').$path;
    }

    public function svgQr(int $ukuran = 220): string
    {
        return QrCode::svg($this->tautanQr(), $ukuran);
    }

    /**
     * Tentukan URL dasar untuk QR code agar dapat diakses dari handphone (tidak memakai localhost/127.0.0.1
     * ketika IP jaringan lokal tersedia atau URL khusus telah dikonfigurasi).
     */
    public static function dasarUrlQr(?string $override = null): string
    {
        $konfig = $override ?: (session()->has('qr_base_url') ? session('qr_base_url') : null) ?: config('resto.qr_base_url');
        if (is_string($konfig) && trim($konfig) !== '') {
            return rtrim(trim($konfig), '/');
        }

        $req = request();
        $skema = $req->getScheme();
        $host = $req->getHost();
        $port = $req->getPort();

        if (in_array(strtolower($host), ['localhost', '127.0.0.1', '::1', '[::1]'], true)) {
            $ipLokal = self::ipLokal();
            if ($ipLokal !== null) {
                $host = $ipLokal;
            }
        }

        $portBawaan = ($skema === 'http' && $port === 80) || ($skema === 'https' && $port === 443);

        return $skema.'://'.$host.($port && ! $portBawaan ? ':'.$port : '');
    }

    public static function ipLokal(): ?string
    {
        $namaHost = gethostname();
        if (! is_string($namaHost) || $namaHost === '') {
            return null;
        }

        $daftarIp = @gethostbynamel($namaHost);
        if (! is_array($daftarIp)) {
            return null;
        }

        $kandidat = array_values(array_filter($daftarIp, function (string $ip): bool {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return false;
            }

            return ! str_starts_with($ip, '127.') && ! str_starts_with($ip, '169.254.');
        }));

        if ($kandidat === []) {
            return null;
        }

        foreach ($kandidat as $ip) {
            if (str_starts_with($ip, '192.168.') && $ip !== '192.168.56.1') {
                return $ip;
            }
        }

        foreach ($kandidat as $ip) {
            if (str_starts_with($ip, '10.')) {
                return $ip;
            }
        }

        return $kandidat[0];
    }

    public static function buatKodeQr(): string
    {
        $huruf = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

        do {
            $kode = 'MJK-';
            for ($i = 0; $i < 8; $i++) {
                $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
        } while (self::where('kode_qr', $kode)->exists());

        return $kode;
    }
}
