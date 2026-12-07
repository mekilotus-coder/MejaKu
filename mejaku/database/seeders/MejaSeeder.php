<?php

namespace Database\Seeders;

use App\Models\Meja;
use Illuminate\Database\Seeder;

class MejaSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['A1', 2, 'Dalam ruangan'], ['A2', 2, 'Dalam ruangan'], ['A3', 4, 'Dalam ruangan'],
            ['A4', 4, 'Dalam ruangan'], ['B1', 4, 'Teras'], ['B2', 4, 'Teras'],
            ['B3', 6, 'Teras'], ['C1', 10, 'Ruang keluarga'],
        ];

        foreach ($daftar as [$nomor, $kapasitas, $lokasi]) {
            Meja::firstOrCreate(['nomor' => $nomor], compact('kapasitas', 'lokasi'));
        }
    }
}
