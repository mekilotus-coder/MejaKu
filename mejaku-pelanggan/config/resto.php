<?php

return [
    'nama' => 'MejaKu',
    'alamat' => env('RESTO_ALAMAT', 'Jl. Contoh No. 10, Jakarta'),
    'telepon' => env('RESTO_TELEPON', '0812-0000-0000'),
    'jam_buka' => env('RESTO_JAM_BUKA', '10:00'),
    'jam_tutup' => env('RESTO_JAM_TUTUP', '22:00'),
    'durasi_menit' => 120,
    'toleransi_menit' => 15,
    'min_reservasi_menit' => 30,
    'maks_hari_reservasi' => 30,
    'maks_qty' => 50,
    'kasir_url' => rtrim(env('KASIR_URL', 'http://localhost:8000'), '/'),
];
