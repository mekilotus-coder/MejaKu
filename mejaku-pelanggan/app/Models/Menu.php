<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use SoftDeletes;

    public const KATEGORI = ['makanan' => 'Makanan', 'minuman' => 'Minuman'];

    protected $fillable = ['nama', 'kategori', 'deskripsi', 'harga', 'gambar', 'tersedia'];

    protected function casts(): array
    {
        return ['harga' => 'integer', 'tersedia' => 'boolean'];
    }

    public function getGambarUrlAttribute(): string
    {
        $path = $this->gambar ?: 'images/menu/default.svg';

        if (str_starts_with($path, 'uploads/') && ! is_file(public_path($path))) {
            return config('resto.kasir_url').'/'.$path;
        }

        return asset($path);
    }
}
