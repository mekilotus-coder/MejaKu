<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['Nasi Goreng Spesial', 'makanan', 25000, 'Nasi goreng dengan telur mata sapi, ayam suwir, dan acar.', 'nasi-goreng'],
            ['Mie Goreng', 'makanan', 22000, 'Mie goreng bumbu rumahan dengan sayur dan telur.', 'mie-goreng'],
            ['Ayam Bakar', 'makanan', 28000, 'Ayam bakar bumbu kecap, disajikan dengan nasi dan lalapan.', 'ayam-bakar'],
            ['Ayam Geprek', 'makanan', 23000, 'Ayam goreng tepung dengan sambal bawang dan nasi.', 'ayam-geprek'],
            ['Kentang Goreng', 'makanan', 15000, 'Kentang goreng renyah dengan saus sambal.', 'kentang-goreng'],
            ['Dimsum Ayam', 'makanan', 18000, 'Empat potong dimsum ayam kukus dengan saus.', 'dimsum'],
            ['Kopi Susu Gula Aren', 'minuman', 18000, 'Espresso, susu segar, dan gula aren.', 'kopi-susu'],
            ['Americano', 'minuman', 15000, 'Kopi hitam dari espresso pilihan.', 'americano'],
            ['Es Teh Manis', 'minuman', 6000, 'Teh seduh dingin dengan gula asli.', 'es-teh'],
            ['Matcha Latte', 'minuman', 22000, 'Matcha dan susu segar dingin.', 'matcha'],
            ['Jus Alpukat', 'minuman', 17000, 'Alpukat segar dengan susu cokelat.', 'jus-alpukat'],
            ['Jus Jeruk', 'minuman', 14000, 'Perasan jeruk segar.', 'jus-jeruk'],
        ];

        foreach ($daftar as [$nama, $kategori, $harga, $deskripsi, $gambar]) {
            Menu::withTrashed()->firstOrCreate(['nama' => $nama], [
                'kategori' => $kategori,
                'harga' => $harga,
                'deskripsi' => $deskripsi,
                'gambar' => "images/menu/{$gambar}.svg",
            ]);
        }
    }
}
