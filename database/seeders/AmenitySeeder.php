<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['nama' => 'Water Heater / Air Hangat', 'ikon' => 'flame', 'urutan' => 1],
            ['nama' => 'Wi-Fi Cepat', 'ikon' => 'wifi', 'urutan' => 2],
            ['nama' => 'Dapur Lengkap', 'ikon' => 'utensils', 'urutan' => 3],
            ['nama' => 'Alat BBQ', 'ikon' => 'grill', 'urutan' => 4],
            ['nama' => 'Smart TV', 'ikon' => 'tv', 'urutan' => 5],
            ['nama' => 'Parkir Luas', 'ikon' => 'car', 'urutan' => 6],
            ['nama' => 'View Pegunungan', 'ikon' => 'mountain', 'urutan' => 7],
            ['nama' => 'Ruang Keluarga', 'ikon' => 'sofa', 'urutan' => 8],
            ['nama' => 'Balkon / Teras Sunrise', 'ikon' => 'sun', 'urutan' => 9],
            ['nama' => 'Pemanas Ruangan / Perapian', 'ikon' => 'fire', 'urutan' => 10],
        ];

        foreach ($items as $item) {
            Amenity::query()->updateOrCreate(
                ['nama' => $item['nama']],
                ['ikon' => $item['ikon'], 'urutan' => $item['urutan']]
            );
        }
    }
}
