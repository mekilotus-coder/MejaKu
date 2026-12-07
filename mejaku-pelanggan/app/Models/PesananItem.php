<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananItem extends Model
{
    protected $table = 'pesanan_item';

    protected $fillable = ['pesanan_id', 'menu_id', 'nama_menu', 'harga', 'qty', 'subtotal'];

    protected function casts(): array
    {
        return ['harga' => 'integer', 'qty' => 'integer', 'subtotal' => 'integer'];
    }
}
