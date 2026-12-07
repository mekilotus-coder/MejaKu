<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuRequest;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $menus = Menu::query()
            ->when($request->string('cari')->toString(), fn ($q, $v) => $q->where('nama', 'like', "%{$v}%"))
            ->when($request->string('kategori')->toString(), fn ($q, $v) => $q->where('kategori', $v))
            ->orderBy('kategori')->orderBy('nama')
            ->paginate(12)->withQueryString();

        return view('admin.menu.index', compact('menus'));
    }

    public function create()
    {
        return view('admin.menu.form', ['menu' => new Menu(['tersedia' => true])]);
    }

    public function store(MenuRequest $request)
    {
        Menu::create($this->data($request));

        return redirect()->route('admin.menu.index')->with('sukses', 'Menu berhasil ditambahkan.');
    }

    public function edit(Menu $menu)
    {
        return view('admin.menu.form', compact('menu'));
    }

    public function update(MenuRequest $request, Menu $menu)
    {
        $lama = $menu->gambar;
        $menu->update($this->data($request));

        if ($menu->gambar !== $lama) {
            $this->hapusFoto($lama);
        }

        return redirect()->route('admin.menu.index')->with('sukses', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();

        return back()->with('sukses', 'Menu dihapus. Riwayat penjualan tetap tersimpan.');
    }

    public function toggle(Menu $menu)
    {
        $menu->update(['tersedia' => ! $menu->tersedia]);

        return back()->with('sukses', $menu->nama.($menu->tersedia ? ' tersedia kembali.' : ' ditandai habis.'));
    }

    private function data(MenuRequest $request): array
    {
        $data = $request->safe()->except('foto');

        if ($foto = $request->file('foto')) {
            $nama = Str::random(24).'.'.$foto->extension();
            $foto->move(public_path('uploads/menu'), $nama);
            $data['gambar'] = 'uploads/menu/'.$nama;
        }

        return $data;
    }

    private function hapusFoto(?string $path): void
    {
        // hanya hapus foto unggahan, gambar bawaan tetap disimpan
        if ($path && str_starts_with($path, 'uploads/')) {
            File::delete(public_path($path));
        }
    }
}
