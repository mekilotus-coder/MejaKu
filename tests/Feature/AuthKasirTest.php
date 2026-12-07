<?php

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('halaman login kasir menampilkan input username dan tidak memakai input email', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Username')
        ->assertSee('name="username"', false)
        ->assertDontSee('placeholder="admin"', false)
        ->assertDontSee('name="email"', false);
});

test('kasir dapat masuk menggunakan username dan kata sandi', function () {
    $kasir = User::create([
        'name' => 'Kasir Utama',
        'username' => 'kasir01',
        'password' => 'rahasia123',
    ]);

    $this->post(route('login'), [
        'username' => 'kasir01',
        'password' => 'rahasia123',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($kasir);
});

test('login kasir gagal jika username atau kata sandi salah', function () {
    User::create([
        'name' => 'Kasir Utama',
        'username' => 'kasir01',
        'password' => 'rahasia123',
    ]);

    $this->post(route('login'), [
        'username' => 'kasir01',
        'password' => 'salah123',
    ])->assertRedirect()
        ->assertSessionHas('gagal', 'Username atau kata sandi salah.');

    $this->assertGuest();
});

test('seeder membuat akun kasir dengan username bawaan admin tanpa email default', function () {
    $this->seed(UserSeeder::class);

    $user = User::first();
    expect($user)->not->toBeNull()
        ->and($user->username)->toBe('admin')
        ->and($user->email)->toBeNull();

    $this->post(route('login'), [
        'username' => 'admin',
        'password' => config('admin.password'),
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
});

test('halaman ganti username dan kata sandi tampil di sidebar dan form', function () {
    $kasir = User::create([
        'name' => 'Kasir Utama',
        'username' => 'admin',
        'password' => 'rahasia123',
    ]);

    $this->actingAs($kasir)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Ganti username &amp; kata sandi', false);

    $this->actingAs($kasir)
        ->get(route('admin.sandi'))
        ->assertOk()
        ->assertSee('Ganti Username &amp; Kata Sandi', false)
        ->assertSee('name="username"', false)
        ->assertSee('value="admin"', false);
});

test('kasir dapat mengganti username saja tanpa mengganti kata sandi', function () {
    $kasir = User::create([
        'name' => 'Kasir Utama',
        'username' => 'admin',
        'password' => 'rahasia123',
    ]);

    $this->actingAs($kasir)
        ->put(route('admin.sandi.ubah'), [
            'username' => 'kasir_baru',
            'sandi_lama' => 'rahasia123',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('sukses', 'Username berhasil diganti.');

    expect($kasir->fresh()->username)->toBe('kasir_baru');

    $this->post(route('admin.logout'));

    $this->post(route('login'), [
        'username' => 'kasir_baru',
        'password' => 'rahasia123',
    ])->assertRedirect(route('dashboard'));
});

test('kasir dapat mengganti username dan kata sandi sekaligus serta ditolak jika sandi lama salah', function () {
    $kasir = User::create([
        'name' => 'Kasir Utama',
        'username' => 'admin',
        'password' => 'rahasia123',
    ]);

    $this->actingAs($kasir)
        ->put(route('admin.sandi.ubah'), [
            'username' => 'kasir_pro',
            'sandi_lama' => 'salah123',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])
        ->assertSessionHasErrors('sandi_lama');

    expect($kasir->fresh()->username)->toBe('admin');

    $this->actingAs($kasir)
        ->put(route('admin.sandi.ubah'), [
            'username' => 'kasir_pro',
            'sandi_lama' => 'rahasia123',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('sukses', 'Username dan kata sandi berhasil diganti.');

    expect($kasir->fresh()->username)->toBe('kasir_pro');

    $this->post(route('admin.logout'));

    $this->post(route('login'), [
        'username' => 'kasir_pro',
        'password' => 'sandibaru123',
    ])->assertRedirect(route('dashboard'));
});
