<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meja extends Model
{
    protected $table = 'meja';

    protected $fillable = ['nomor', 'kapasitas', 'lokasi', 'status'];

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
}
