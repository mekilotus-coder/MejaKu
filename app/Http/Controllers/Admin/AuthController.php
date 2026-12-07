<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function form()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data, $request->boolean('ingat'))) {
            return back()->withInput($request->only('username'))->with('gagal', 'Username atau kata sandi salah.');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Anda sudah keluar.');
    }

    public function formSandi()
    {
        return view('admin.sandi');
    }

    public function ubahSandi(Request $request)
    {
        $user = $request->user();
        $request->merge(['username' => trim((string) $request->input('username'))]);

        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'sandi_lama' => ['required', 'current_password'],
            'password' => ['nullable', 'confirmed', 'different:sandi_lama', Password::min(8)],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
        ]);

        $perubahan = ['username' => $data['username']];
        $usernameBerubah = $data['username'] !== $user->username;
        $sandiBerubah = filled($data['password'] ?? null);

        if ($sandiBerubah) {
            $perubahan['password'] = $data['password'];
        }

        $user->update($perubahan);

        $pesan = match (true) {
            $usernameBerubah && $sandiBerubah => 'Username dan kata sandi berhasil diganti.',
            $usernameBerubah => 'Username berhasil diganti.',
            $sandiBerubah => 'Kata sandi berhasil diganti.',
            default => 'Data akun disimpan.',
        };

        return redirect()->route('dashboard')->with('sukses', $pesan);
    }
}
