<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun awal Owner (wajib ganti password saat go-live produksi)
        User::query()->firstOrCreate(
            ['email' => env('OWNER_EMAIL', 'owner@villadieng.local')],
            [
                'name' => env('OWNER_NAME', 'Owner Villa Dieng'),
                'password' => Hash::make(env('OWNER_PASSWORD', 'password123')),
                'role' => UserRole::Owner,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Akun contoh Admin operasional untuk development lokal
        if (! app()->isProduction()) {
            User::query()->firstOrCreate(
                ['email' => 'admin@villadieng.local'],
                [
                    'name' => 'Admin Operasional',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::Admin,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        $this->call([
            AmenitySeeder::class,
            SettingSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call([
                DemoSeeder::class,
            ]);
        }
    }
}
