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

    public function tautanQr(): string
    {
        return config('resto.pelanggan_url').'/meja/'.$this->kode_qr;
    }

    public function svgQr(int $ukuran = 220): string
    {
        return QrCode::svg($this->tautanQr(), $ukuran);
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
