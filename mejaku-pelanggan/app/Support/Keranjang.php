<?php

namespace App\Support;

use App\Models\Menu;
use Illuminate\Support\Collection;

/** Keranjang disimpan di session sebagai [menu_id => qty]. Harga selalu diambil dari database. */
class Keranjang
{
    private const KUNCI = 'keranjang';

    public function mentah(): array
    {
        return session(self::KUNCI, []);
    }

    public function atur(int $menuId, int $qty): void
    {
        $data = $this->mentah();

        if ($qty <= 0) {
            unset($data[$menuId]);
        } else {
            $data[$menuId] = min($qty, config('resto.maks_qty'));
        }

        session([self::KUNCI => $data]);
    }

    public function tambah(int $menuId, int $qty): void
    {
        $this->atur($menuId, ($this->mentah()[$menuId] ?? 0) + $qty);
    }

    public function kosongkan(): void
    {
        session()->forget(self::KUNCI);
    }

    public function jumlah(): int
    {
        return array_sum($this->mentah());
    }

    /** Baris keranjang untuk menu yang masih tersedia. Menu yang habis otomatis dikeluarkan. */
    public function baris(): Collection
    {
        $data = $this->mentah();
        $menus = Menu::whereIn('id', array_keys($data))->where('tersedia', true)->get()->keyBy('id');
        $valid = array_intersect_key($data, $menus->all());

        if (count($valid) !== count($data)) {
            session([self::KUNCI => $valid]);
            session()->flash('peringatan', 'Beberapa menu di keranjang sudah tidak tersedia dan telah dihapus.');
        }

        return collect($valid)->map(fn (int $qty, int $id) => (object) [
            'menu' => $menus[$id],
            'qty' => $qty,
            'subtotal' => $menus[$id]->harga * $qty,
        ])->values();
    }
}
