<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Generator QR Code (ISO/IEC 18004, mode Byte, Error Correction Level M, Versi 1-10) dalam format SVG.
 */
class QrCode
{
    /**
     * Tabel kapasitas versi 1..10 untuk Error Correction Level M:
     * [totalDataCodewords, ecPerBlock, [[jumlahBlok, dataPerBlok], ...], posisiAlignment]
     */
    private const VERSI = [
        1 => [16, 10, [[1, 16]], []],
        2 => [28, 16, [[1, 28]], [6, 18]],
        3 => [44, 26, [[1, 44]], [6, 22]],
        4 => [64, 18, [[2, 32]], [6, 26]],
        5 => [86, 24, [[2, 43]], [6, 30]],
        6 => [108, 16, [[4, 27]], [6, 34]],
        7 => [124, 18, [[4, 31]], [6, 22, 38]],
        8 => [154, 22, [[2, 38], [2, 39]], [6, 24, 42]],
        9 => [182, 22, [[3, 36], [2, 37]], [6, 26, 46]],
        10 => [216, 26, [[4, 43], [1, 44]], [6, 28, 50]],
    ];

    public static function svg(string $teks, int $ukuran = 220, int $zonaTenang = 4): string
    {
        $matriks = self::matriks($teks);
        $n = count($matriks);
        $total = $n + ($zonaTenang * 2);

        $path = [];
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($matriks[$y][$x]) {
                    $px = $x + $zonaTenang;
                    $py = $y + $zonaTenang;
                    $path[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        $d = implode('', $path);
        $aman = htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$total} {$total}" width="{$ukuran}" height="{$ukuran}" shape-rendering="crispEdges" role="img" aria-label="QR Code {$aman}"><rect width="{$total}" height="{$total}" fill="#ffffff"/><path d="{$d}" fill="#000000"/></svg>
SVG;
    }

    /** @return array<int, array<int, bool>> */
    public static function matriks(string $teks): array
    {
        $bytes = array_values(unpack('C*', $teks) ?: []);
        $panjang = count($bytes);
        $versi = self::pilihVersi($panjang);
        [$totalData, $ecPerBlok, $grupBlok, $posisiAlign] = self::VERSI[$versi];

        $dataCodewords = self::bentukDataCodewords($bytes, $versi, $totalData);
        $aliranBit = self::susunBlokDanEc($dataCodewords, $ecPerBlok, $grupBlok);

        $ukuran = 17 + (4 * $versi);
        $grid = array_fill(0, $ukuran, array_fill(0, $ukuran, null));
        $fungsi = array_fill(0, $ukuran, array_fill(0, $ukuran, false));

        self::pasangPolaTetap($grid, $fungsi, $ukuran, $versi, $posisiAlign);
        self::pasangData($grid, $fungsi, $ukuran, $aliranBit);

        $maskTerbaik = 0;
        $skorTerbaik = PHP_INT_MAX;
        $hasilTerbaik = [];

        for ($mask = 0; $mask < 8; $mask++) {
            $kandidat = self::terapkanMask($grid, $fungsi, $ukuran, $mask);
            self::pasangInfoFormat($kandidat, $ukuran, $mask);
            $skor = self::hitungPenalti($kandidat, $ukuran);
            if ($skor < $skorTerbaik) {
                $skorTerbaik = $skor;
                $maskTerbaik = $mask;
                $hasilTerbaik = $kandidat;
            }
        }

        return array_map(
            fn (array $baris) => array_map(fn (?bool $sel) => (bool) $sel, $baris),
            $hasilTerbaik
        );
    }

    private static function pilihVersi(int $panjangByte): int
    {
        foreach (self::VERSI as $versi => [$totalData]) {
            $bitHeader = 4 + ($versi >= 10 ? 16 : 8);
            $kapasitasByte = intdiv(($totalData * 8) - $bitHeader, 8);
            if ($panjangByte <= $kapasitasByte) {
                return $versi;
            }
        }

        throw new InvalidArgumentException('Data QR terlalu panjang (maksimal 213 byte).');
    }

    /**
     * @param  array<int, int>  $bytes
     * @return array<int, int>
     */
    private static function bentukDataCodewords(array $bytes, int $versi, int $totalData): array
    {
        $bits = [];
        self::tambahBit($bits, 0b0100, 4); // mode Byte
        self::tambahBit($bits, count($bytes), $versi >= 10 ? 16 : 8);

        foreach ($bytes as $b) {
            self::tambahBit($bits, $b, 8);
        }

        $sisa = ($totalData * 8) - count($bits);
        self::tambahBit($bits, 0, min(4, max(0, $sisa)));

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $codewords[] = $val;
        }

        $pad = [0xEC, 0x11];
        $idx = 0;
        while (count($codewords) < $totalData) {
            $codewords[] = $pad[$idx % 2];
            $idx++;
        }

        return $codewords;
    }

    /**
     * @param  array<int, int>  $dataCodewords
     * @param  array<int, array{0: int, 1: int}>  $grupBlok
     * @return array<int, int>
     */
    private static function susunBlokDanEc(array $dataCodewords, int $ecPerBlok, array $grupBlok): array
    {
        $blokData = [];
        $blokEc = [];
        $offset = 0;
        $maksData = 0;

        foreach ($grupBlok as [$jumlahBlok, $dataPerBlok]) {
            $maksData = max($maksData, $dataPerBlok);
            for ($i = 0; $i < $jumlahBlok; $i++) {
                $potongan = array_slice($dataCodewords, $offset, $dataPerBlok);
                $offset += $dataPerBlok;
                $blokData[] = $potongan;
                $blokEc[] = self::hitungReedSolomon($potongan, $ecPerBlok);
            }
        }

        $hasil = [];
        for ($i = 0; $i < $maksData; $i++) {
            foreach ($blokData as $blok) {
                if (isset($blok[$i])) {
                    $hasil[] = $blok[$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlok; $i++) {
            foreach ($blokEc as $ec) {
                $hasil[] = $ec[$i];
            }
        }

        $bits = [];
        foreach ($hasil as $byte) {
            self::tambahBit($bits, $byte, 8);
        }

        return $bits;
    }

    /**
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    private static function hitungReedSolomon(array $data, int $jumlahEc): array
    {
        $gen = [1];
        for ($i = 0; $i < $jumlahEc; $i++) {
            $baru = array_fill(0, count($gen) + 1, 0);
            $faktor = self::gfExp($i);
            foreach ($gen as $j => $coef) {
                $baru[$j] ^= $coef;
                $baru[$j + 1] ^= self::gfMul($coef, $faktor);
            }
            $gen = $baru;
        }

        $reg = array_merge($data, array_fill(0, $jumlahEc, 0));
        $panjangData = count($data);

        for ($i = 0; $i < $panjangData; $i++) {
            $lead = $reg[$i];
            if ($lead !== 0) {
                for ($j = 1; $j <= $jumlahEc; $j++) {
                    $reg[$i + $j] ^= self::gfMul($gen[$j], $lead);
                }
            }
        }

        return array_slice($reg, $panjangData);
    }

    private static function gfExp(int $pangkat): int
    {
        $v = 1;
        for ($i = 0; $i < $pangkat; $i++) {
            $v <<= 1;
            if ($v & 0x100) {
                $v ^= 0x11D;
            }
        }

        return $v;
    }

    private static function gfMul(int $a, int $b): int
    {
        $hasil = 0;
        for ($i = 0; $i < 8; $i++) {
            if ($b & 1) {
                $hasil ^= $a;
            }
            $tinggi = $a & 0x80;
            $a = ($a << 1) & 0xFF;
            if ($tinggi) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }

        return $hasil;
    }

    private static function pasangPolaTetap(array &$grid, array &$fungsi, int $ukuran, int $versi, array $posisiAlign): void
    {
        // Finder pattern + separator
        self::pasangFinder($grid, $fungsi, $ukuran, 0, 0);
        self::pasangFinder($grid, $fungsi, $ukuran, $ukuran - 7, 0);
        self::pasangFinder($grid, $fungsi, $ukuran, 0, $ukuran - 7);

        // Timing pattern
        for ($i = 8; $i < $ukuran - 8; $i++) {
            $gelap = ($i % 2) === 0;
            self::setFungsi($grid, $fungsi, $i, 6, $gelap);
            self::setFungsi($grid, $fungsi, 6, $i, $gelap);
        }

        // Alignment pattern (lewati hanya yang menimpa 3 finder di sudut)
        foreach ($posisiAlign as $cy) {
            foreach ($posisiAlign as $cx) {
                $timpaFinder = ($cx <= 8 && $cy <= 8)
                    || ($cx >= $ukuran - 9 && $cy <= 8)
                    || ($cx <= 8 && $cy >= $ukuran - 9);
                if ($timpaFinder) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $gelap = max(abs($dx), abs($dy)) !== 1;
                        self::setFungsi($grid, $fungsi, $cx + $dx, $cy + $dy, $gelap);
                    }
                }
            }
        }

        // Dark module
        self::setFungsi($grid, $fungsi, 8, (4 * $versi) + 9, true);

        // Area format info (diisi nilai placeholder agar tidak ditempati bit data)
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                self::setFungsi($grid, $fungsi, 8, $i, false);
                self::setFungsi($grid, $fungsi, $i, 8, false);
            }
        }
        for ($i = 0; $i < 8; $i++) {
            self::setFungsi($grid, $fungsi, $ukuran - 1 - $i, 8, false);
            if ($i < 7) {
                self::setFungsi($grid, $fungsi, 8, $ukuran - 1 - $i, false);
            }
        }

        // Area version info (versi 7 ke atas)
        if ($versi >= 7) {
            $rem = $versi;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
            }
            $verBits = ($versi << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (bool) (($verBits >> $i) & 1);
                $a = $ukuran - 11 + ($i % 3);
                $b = intdiv($i, 3);
                self::setFungsi($grid, $fungsi, $a, $b, $bit);
                self::setFungsi($grid, $fungsi, $b, $a, $bit);
            }
        }
    }

    private static function pasangFinder(array &$grid, array &$fungsi, int $ukuran, int $x0, int $y0): void
    {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $x0 + $dx;
                $y = $y0 + $dy;
                if ($x < 0 || $y < 0 || $x >= $ukuran || $y >= $ukuran) {
                    continue;
                }
                $dist = max(abs($dx - 3), abs($dy - 3));
                $gelap = $dist === 0 || $dist === 1 || $dist === 3;
                self::setFungsi($grid, $fungsi, $x, $y, $gelap);
            }
        }
    }

    private static function setFungsi(array &$grid, array &$fungsi, int $x, int $y, bool $nilai): void
    {
        $grid[$y][$x] = $nilai;
        $fungsi[$y][$x] = true;
    }

    /** @param array<int, int> $aliranBit */
    private static function pasangData(array &$grid, array $fungsi, int $ukuran, array $aliranBit): void
    {
        $idx = 0;
        $naik = true;

        for ($kanan = $ukuran - 1; $kanan >= 1; $kanan -= 2) {
            if ($kanan === 6) {
                $kanan = 5;
            }
            for ($langkah = 0; $langkah < $ukuran; $langkah++) {
                $y = $naik ? ($ukuran - 1 - $langkah) : $langkah;
                for ($geser = 0; $geser < 2; $geser++) {
                    $x = $kanan - $geser;
                    if (! $fungsi[$y][$x]) {
                        $grid[$y][$x] = (bool) ($aliranBit[$idx] ?? 0);
                        $idx++;
                    }
                }
            }
            $naik = ! $naik;
        }
    }

    private static function terapkanMask(array $grid, array $fungsi, int $ukuran, int $mask): array
    {
        for ($y = 0; $y < $ukuran; $y++) {
            for ($x = 0; $x < $ukuran; $x++) {
                if ($fungsi[$y][$x]) {
                    continue;
                }
                $balik = match ($mask) {
                    0 => (($y + $x) % 2) === 0,
                    1 => ($y % 2) === 0,
                    2 => ($x % 3) === 0,
                    3 => (($y + $x) % 3) === 0,
                    4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
                    5 => ((($y * $x) % 2) + (($y * $x) % 3)) === 0,
                    6 => (((($y * $x) % 2) + (($y * $x) % 3)) % 2) === 0,
                    7 => (((($y + $x) % 2) + (($y * $x) % 3)) % 2) === 0,
                };
                if ($balik) {
                    $grid[$y][$x] = ! $grid[$y][$x];
                }
            }
        }

        return $grid;
    }

    private static function pasangInfoFormat(array &$grid, int $ukuran, int $mask): void
    {
        // EC Level M = 0b00
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        for ($i = 0; $i <= 5; $i++) {
            $grid[$i][8] = (bool) (($bits >> $i) & 1);
        }
        $grid[7][8] = (bool) (($bits >> 6) & 1);
        $grid[8][8] = (bool) (($bits >> 7) & 1);
        $grid[8][7] = (bool) (($bits >> 8) & 1);
        for ($i = 9; $i < 15; $i++) {
            $grid[8][14 - $i] = (bool) (($bits >> $i) & 1);
        }

        for ($i = 0; $i < 8; $i++) {
            $grid[8][$ukuran - 1 - $i] = (bool) (($bits >> $i) & 1);
        }
        for ($i = 8; $i < 15; $i++) {
            $grid[$ukuran - 15 + $i][8] = (bool) (($bits >> $i) & 1);
        }
        $grid[$ukuran - 8][8] = true;
    }

    private static function hitungPenalti(array $grid, int $ukuran): int
    {
        $skor = 0;

        // N1: 5+ modul warna sama berurutan (baris & kolom)
        for ($y = 0; $y < $ukuran; $y++) {
            $runH = 0;
            $prevH = null;
            $runV = 0;
            $prevV = null;
            for ($x = 0; $x < $ukuran; $x++) {
                $h = $grid[$y][$x];
                if ($h === $prevH) {
                    $runH++;
                } else {
                    if ($runH >= 5) {
                        $skor += 3 + ($runH - 5);
                    }
                    $prevH = $h;
                    $runH = 1;
                }

                $v = $grid[$x][$y];
                if ($v === $prevV) {
                    $runV++;
                } else {
                    if ($runV >= 5) {
                        $skor += 3 + ($runV - 5);
                    }
                    $prevV = $v;
                    $runV = 1;
                }
            }
            if ($runH >= 5) {
                $skor += 3 + ($runH - 5);
            }
            if ($runV >= 5) {
                $skor += 3 + ($runV - 5);
            }
        }

        // N2: blok 2x2 warna sama
        for ($y = 0; $y < $ukuran - 1; $y++) {
            for ($x = 0; $x < $ukuran - 1; $x++) {
                $c = $grid[$y][$x];
                if ($c === $grid[$y][$x + 1] && $c === $grid[$y + 1][$x] && $c === $grid[$y + 1][$x + 1]) {
                    $skor += 3;
                }
            }
        }

        // N3: pola mirip finder 1:1:3:1:1
        $pola1 = [true, false, true, true, true, false, true, false, false, false, false];
        $pola2 = [false, false, false, false, true, false, true, true, true, false, true];
        for ($y = 0; $y < $ukuran; $y++) {
            for ($x = 0; $x <= $ukuran - 11; $x++) {
                $cocokH1 = true;
                $cocokH2 = true;
                $cocokV1 = true;
                $cocokV2 = true;
                for ($k = 0; $k < 11; $k++) {
                    if ($grid[$y][$x + $k] !== $pola1[$k]) {
                        $cocokH1 = false;
                    }
                    if ($grid[$y][$x + $k] !== $pola2[$k]) {
                        $cocokH2 = false;
                    }
                    if ($grid[$x + $k][$y] !== $pola1[$k]) {
                        $cocokV1 = false;
                    }
                    if ($grid[$x + $k][$y] !== $pola2[$k]) {
                        $cocokV2 = false;
                    }
                }
                if ($cocokH1 || $cocokH2) {
                    $skor += 40;
                }
                if ($cocokV1 || $cocokV2) {
                    $skor += 40;
                }
            }
        }

        // N4: rasio modul gelap
        $gelap = 0;
        for ($y = 0; $y < $ukuran; $y++) {
            for ($x = 0; $x < $ukuran; $x++) {
                if ($grid[$y][$x]) {
                    $gelap++;
                }
            }
        }
        $persen = ($gelap * 100) / ($ukuran * $ukuran);
        $prevKel = (int) (floor($persen / 5) * 5);
        $nextKel = (int) (ceil($persen / 5) * 5);
        $skor += min(abs($prevKel - 50) / 5, abs($nextKel - 50) / 5) * 10;

        return (int) $skor;
    }

    /** @param array<int, int> $bits */
    private static function tambahBit(array &$bits, int $nilai, int $panjang): void
    {
        for ($i = $panjang - 1; $i >= 0; $i--) {
            $bits[] = ($nilai >> $i) & 1;
        }
    }
}
