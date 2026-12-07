<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => config('admin.username')],
            [
                'name' => 'Kasir MejaKu',
                'password' => config('admin.password'),
            ]
        );
    }
}
