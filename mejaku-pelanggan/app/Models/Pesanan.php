<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    public const TIPE = ['reservasi' => 'Reservasi', 'di_tempat' => 'Makan di Tempat'];

    /** [label, warna bootstrap] */
    public const STATUS = [
        'menunggu' => ['Menunggu Konfirmasi', 'warning'],
        'diterima' => ['Diterima', 'primary'],
        'ditolak' => ['Ditolak', 'danger'],
        'selesai' => ['Selesai', 'success'],
        'dibatalkan' => ['Dibatalkan', 'secondary'],
    ];

    protected $fillable = [
        'kode', 'tipe', 'nama', 'no_wa', 'meja_id', 'waktu', 'jumlah_tamu', 'catatan', 'total',
        'status', 'pembayaran', 'metode_bayar', 'uang_diterima', 'bukti_bayar', 'alasan',
        'duduk_pada', 'dibayar_pada', 'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'duduk_pada' => 'datetime',
            'dibayar_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'total' => 'integer',
            'uang_diterima' => 'integer',
            'jumlah_tamu' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PesananItem::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', ['menunggu', 'diterima']);
    }

    /** Pesanan aktif yang jadwalnya bertabrakan dengan waktu tertentu. */
    public function scopeBentrok(Builder $query, \DateTimeInterface $waktu): Builder
    {
        $durasi = config('resto.durasi_menit');
        $waktu = Carbon::instance($waktu);

        return $query->aktif()
            ->where('waktu', '>', $waktu->copy()->subMinutes($durasi))
            ->where('waktu', '<', $waktu->copy()->addMinutes($durasi));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status][0];
    }

    public function getStatusWarnaAttribute(): string
    {
        return self::STATUS[$this->status][1];
    }

    public function getTipeLabelAttribute(): string
    {
        return self::TIPE[$this->tipe];
    }

    public function getTerlambatAttribute(): bool
    {
        return $this->tipe === 'reservasi'
            && $this->status === 'diterima'
            && ! $this->duduk_pada
            && now()->greaterThan($this->waktu->copy()->addMinutes(config('resto.toleransi_menit')));
    }

    public static function buatKode(): string
    {
        // tanpa huruf/angka yang mirip (0, O, 1, I, L)
        $huruf = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        do {
            $kode = 'MJ-';
            for ($i = 0; $i < 6; $i++) {
                $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
        } while (self::where('kode', $kode)->exists());

        return $kode;
    }
}
