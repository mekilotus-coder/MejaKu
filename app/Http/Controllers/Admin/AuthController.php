<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function form()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::attempt($data, $request->boolean('ingat'))) {
            return back()->withInput($request->only('email'))->with('gagal', 'Email atau kata sandi salah.');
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
        $data = $request->validate([
            'sandi_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:sandi_lama', Password::min(8)],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('dashboard')->with('sukses', 'Kata sandi berhasil diganti.');
    }
}
