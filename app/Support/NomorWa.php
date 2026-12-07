<?php

namespace App\Support;

class NomorWa
{
    /** Ubah +62 812-xxx, 62812xxx, atau 812xxx menjadi 0812xxx. */
    public static function rapikan(?string $nomor): string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);

        if (str_starts_with($angka, '62')) {
            return '0'.substr($angka, 2);
        }

        return str_starts_with($angka, '8') ? '0'.$angka : $angka;
    }

    public static function tautan(string $nomor, string $pesan): string
    {
        return 'https://wa.me/62'.ltrim($nomor, '0').'?text='.rawurlencode($pesan);
    }
}
