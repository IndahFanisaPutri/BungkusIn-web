<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BungkusInDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya membuat 1 akun Super Admin utama agar bisa memverifikasi mitra yang daftar manual
        User::updateOrCreate(
            ['email' => 'admin@bungkusin.com'],
            [
                'name'     => 'Super Admin BungkusIn',
                'phone'    => '081200000001',
                'role'     => 'admin',
                'password' => Hash::make('password'),
            ]
        );
    }
}