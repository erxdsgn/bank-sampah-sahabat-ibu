<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat atau ambil akun admin di tabel users
        $user = User::updateOrCreate(
            ['email' => 'admin@banksampah.com'],
            [
                'username' => 'adminBSSI',
                'password' => '121212',
                'role' => 'admin',
            ]
        );

        // 2. Buat atau perbarui profil admin
        Admin::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama' => 'Administrator Pusat',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Bank Sampah No. 1',
            ]
        );
    }
}

