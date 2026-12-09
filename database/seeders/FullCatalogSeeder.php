<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\VillaStatus;
use App\Models\Amenity;
use App\Models\PriceOverride;
use App\Models\Setting;
use App\Models\User;
use App\Models\Villa;
use App\Models\VillaPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class FullCatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Pastikan akun Owner, master fasilitas dasar, dan pengaturan awal tersedia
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

        $this->call([
            AmenitySeeder::class,
            SettingSeeder::class,
        ]);

        // Tambah 5 fasilitas lanjutan (total 15 fasilitas)
        $extraAmenities = [
            ['nama' => 'Jacuzzi Air Hangat Privat', 'ikon' => 'sparkles', 'urutan' => 11],
            ['nama' => 'Area Api Unggun / Firepit', 'ikon' => 'flame', 'urutan' => 12],
            ['nama' => 'Gazebo View Sunrise', 'ikon' => 'sun', 'urutan' => 13],
            ['nama' => 'Karaoke & Sound System', 'ikon' => 'music', 'urutan' => 14],
            ['nama' => 'Mesin Kopi & Teh Dieng', 'ikon' => 'coffee', 'urutan' => 15],
        ];

        foreach ($extraAmenities as $item) {
            Amenity::query()->firstOrCreate(['nama' => $item['nama']], [
                'ikon' => $item['ikon'],
                'urutan' => $item['urutan'],
            ]);
        }

        // Seed 3 villa utama + 6 foto WebP AI + 9 ulasan tamu
        $this->call([
            DemoSeeder::class,
        ]);

        $allAmenityIds = Amenity::query()->orderBy('urutan')->pluck('id')->all();

        $tenVillas = [
            [
                'nama' => 'Villa Prau Mist Sanctuary',
                'slug' => 'villa-prau-mist-sanctuary',
                'kode_prefix' => 'PRM',
                'kapasitas_tamu' => 8,
                'jumlah_kamar' => 3,
                'jumlah_kamar_mandi' => 2,
                'harga_weekday' => 1150000,
                'harga_weekend' => 1550000,
                'deposit_nominal' => 500000,
                'alamat' => 'Jl. Patak Banteng KM 24, Kejajar, Wonosobo, Jawa Tengah',
                'latitude' => -7.2115000,
                'longitude' => 109.9212000,
                'deskripsi' => 'Villa kayu kontemporer menghadap puncak Gunung Prau dengan dek pandang kabut pagi, ruang keluarga luas, dan area api unggun privat.',
                'is_featured' => true,
                'urutan' => 4,
            ],
            [
                'nama' => 'Villa Sindoro Timber Lodge',
                'slug' => 'villa-sindoro-timber-lodge',
                'kode_prefix' => 'SND',
                'kapasitas_tamu' => 10,
                'jumlah_kamar' => 4,
                'jumlah_kamar_mandi' => 3,
                'harga_weekday' => 1400000,
                'harga_weekend' => 1850000,
                'deposit_nominal' => 500000,
                'alamat' => 'Jl. Raya Tambi Dieng KM 21, Kejajar, Wonosobo, Jawa Tengah',
                'latitude' => -7.2240000,
                'longitude' => 109.9355000,
                'deskripsi' => 'Lodge kayu pinus dua lantai berkapasitas keluarga besar dengan pemandangan kebun teh Tambi dan siluet Gunung Sindoro.',
                'is_featured' => true,
                'urutan' => 5,
            ],
            [
                'nama' => 'Villa Telaga Warna Horizon',
                'slug' => 'villa-telaga-warna-horizon',
                'kode_prefix' => 'TLG',
                'kapasitas_tamu' => 6,
                'jumlah_kamar' => 2,
                'jumlah_kamar_mandi' => 2,
                'harga_weekday' => 850000,
                'harga_weekend' => 1200000,
                'deposit_nominal' => 350000,
                'alamat' => 'Kawasan Dieng Wetan, Kejajar, Wonosobo, Jawa Tengah',
                'latitude' => -7.2138000,
                'longitude' => 109.9144000,
                'deskripsi' => 'Villa minimalis hangat hanya 5 menit dari Telaga Warna dengan jendela kaca besar, water heater 24 jam, dan dapur lengkap.',
                'is_featured' => true,
                'urutan' => 6,
            ],
            [
                'nama' => 'Villa Savana Pangonan Retreat',
                'slug' => 'villa-savana-pangonan-retreat',
                'kode_prefix' => 'SVN',
                'kapasitas_tamu' => 8,
                'jumlah_kamar' => 3,
                'jumlah_kamar_mandi' => 2,
                'harga_weekday' => 1050000,
                'harga_weekend' => 1450000,
                'deposit_nominal' => 400000,
                'alamat' => 'Desa Karangtengah, Batur, Banjarnegara, Jawa Tengah',
                'latitude' => -7.2055000,
                'longitude' => 109.8980000,
                'deskripsi' => 'Hunian privat bergaya Skandinavia pegunungan dengan halaman rumput luas untuk BBQ malam dan akses dekat Bukit Pangonan.',
                'is_featured' => false,
                'urutan' => 7,
            ],
            [
                'nama' => 'Villa Batu Pandang Chalet',
                'slug' => 'villa-batu-pandang-chalet',
                'kode_prefix' => 'BTP',
                'kapasitas_tamu' => 6,
                'jumlah_kamar' => 2,
                'jumlah_kamar_mandi' => 2,
                'harga_weekday' => 920000,
                'harga_weekend' => 1300000,
                'deposit_nominal' => 350000,
                'alamat' => 'Jl. Batu Ratapan Angin, Dieng Wetan, Wonosobo, Jawa Tengah',
                'latitude' => -7.2150000,
                'longitude' => 109.9178000,
                'deskripsi' => 'Chalet batu alam dan kayu jati dengan balkon panorama Telaga Pengilon, cocok untuk staycation keluarga kecil.',
                'is_featured' => false,
                'urutan' => 8,
            ],
            [
                'nama' => 'Villa Kawah Sikidang Glasshouse',
                'slug' => 'villa-kawah-sikidang-glasshouse',
                'kode_prefix' => 'KWS',
                'kapasitas_tamu' => 4,
                'jumlah_kamar' => 2,
                'jumlah_kamar_mandi' => 1,
                'harga_weekday' => 780000,
                'harga_weekend' => 1100000,
                'deposit_nominal' => 300000,
                'alamat' => 'Jl. Kawah Sikidang, Dieng Kulon, Banjarnegara, Jawa Tengah',
                'latitude' => -7.2185000,
                'longitude' => 109.9088000,
                'deskripsi' => 'Villa rumah kaca berdesain arsitektural dengan pemanas ruangan, mesin kopi Dieng, dan suasana tenang jauh dari keramaian.',
                'is_featured' => false,
                'urutan' => 9,
            ],
            [
                'nama' => 'Villa Candi Bima Heritage',
                'slug' => 'villa-candi-bima-heritage',
                'kode_prefix' => 'CNB',
                'kapasitas_tamu' => 12,
                'jumlah_kamar' => 4,
                'jumlah_kamar_mandi' => 3,
                'harga_weekday' => 1650000,
                'harga_weekend' => 2250000,
                'deposit_nominal' => 600000,
                'alamat' => 'Jl. Candi Bima, Dieng Kulon, Banjarnegara, Jawa Tengah',
                'latitude' => -7.2166000,
                'longitude' => 109.9052000,
                'deskripsi' => 'Villa rombongan besar bernuansa batu vulkanik dan kayu hangat dilengkapi ruang karaoke, area makan panjang, dan parkir 4 mobil.',
                'is_featured' => false,
                'urutan' => 10,
            ],
            [
                'nama' => 'Villa Bukit Scooter Cabin',
                'slug' => 'villa-bukit-scooter-cabin',
                'kode_prefix' => 'BKS',
                'kapasitas_tamu' => 4,
                'jumlah_kamar' => 1,
                'jumlah_kamar_mandi' => 1,
                'harga_weekday' => 680000,
                'harga_weekend' => 980000,
                'deposit_nominal' => 250000,
                'alamat' => 'Lereng Bukit Scooter, Dieng Kulon, Banjarnegara, Jawa Tengah',
                'latitude' => -7.1994000,
                'longitude' => 109.9061000,
                'deskripsi' => 'Kabin romantis dan intim di kaki Bukit Scooter dengan teras sunset, jacuzzi air hangat privat, dan pemandangan lampu desa malam hari.',
                'is_featured' => false,
                'urutan' => 11,
            ],
            [
                'nama' => 'Villa Sembungan Cloud House',
                'slug' => 'villa-sembungan-cloud-house',
                'kode_prefix' => 'SMB',
                'kapasitas_tamu' => 10,
                'jumlah_kamar' => 3,
                'jumlah_kamar_mandi' => 2,
                'harga_weekday' => 1350000,
                'harga_weekend' => 1750000,
                'deposit_nominal' => 500000,
                'alamat' => 'Desa Sembungan (Desa Tertinggi di Jawa), Kejajar, Wonosobo',
                'latitude' => -7.2321000,
                'longitude' => 109.9265000,
                'deskripsi' => 'Berada di desa tertinggi Pulau Jawa hanya beberapa menit dari Golden Sunrise Sikunir, lengkap dengan gazebo view matahari terbit.',
                'is_featured' => false,
                'urutan' => 12,
            ],
            [
                'nama' => 'Villa Dieng Plateau Pavilion',
                'slug' => 'villa-dieng-plateau-pavilion',
                'kode_prefix' => 'DPL',
                'kapasitas_tamu' => 14,
                'jumlah_kamar' => 5,
                'jumlah_kamar_mandi' => 4,
                'harga_weekday' => 1950000,
                'harga_weekend' => 2600000,
                'deposit_nominal' => 750000,
                'alamat' => 'Jl. Raya Dieng KM 25, Kejajar, Wonosobo, Jawa Tengah',
                'latitude' => -7.2098000,
                'longitude' => 109.9190000,
                'deskripsi' => 'Paviliun eksklusif terbesar untuk gathering perusahaan atau reuni keluarga besar dengan 5 kamar tidur, jacuzzi, karaoke, dan taman BBQ luas.',
                'is_featured' => false,
                'urutan' => 13,
            ],
        ];

        $defaultAturan = "Check-in mulai 14.00 WIB, check-out maksimal 12.00 WIB.\nDilarang merokok di dalam kamar tidur.\nMenjaga ketenangan lingkungan setelah pukul 22.00 WIB.";
        $defaultFaq = [
            ['q' => 'Apakah air hangat tersedia 24 jam?', 'a' => 'Ya, semua kamar mandi dilengkapi water heater 24 jam.'],
            ['q' => 'Apakah harga untuk 1 villa utuh?', 'a' => 'Ya, seluruh area villa dan fasilitas privat hanya untuk rombongan Anda.'],
        ];

        foreach ($tenVillas as $idx => $item) {
            $villa = Villa::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'nama' => $item['nama'],
                    'kode_prefix' => $item['kode_prefix'],
                    'deskripsi' => $item['deskripsi'],
                    'alamat' => $item['alamat'],
                    'latitude' => $item['latitude'],
                    'longitude' => $item['longitude'],
                    'kapasitas_tamu' => $item['kapasitas_tamu'],
                    'jumlah_kamar' => $item['jumlah_kamar'],
                    'jumlah_kamar_mandi' => $item['jumlah_kamar_mandi'],
                    'jam_checkin' => '14:00:00',
                    'jam_checkout' => '12:00:00',
                    'aturan' => $defaultAturan,
                    'faq' => $defaultFaq,
                    'harga_weekday' => $item['harga_weekday'],
                    'harga_weekend' => $item['harga_weekend'],
                    'hari_weekend' => [5, 6, 7],
                    'min_malam' => 1,
                    'deposit_nominal' => $item['deposit_nominal'],
                    'deposit_catatan' => 'Dititipkan saat check-in dan dikembalikan penuh saat check-out bila tidak ada kerusakan.',
                    'status' => VillaStatus::Aktif,
                    'is_featured' => $item['is_featured'],
                    'urutan' => $item['urutan'],
                ]
            );

            $pickedAmenities = array_slice($allAmenityIds, 0, min(count($allAmenityIds), 10 + ($idx % 6)));
            $villa->amenities()->sync($pickedAmenities);

            if ($villa->photos()->count() === 0) {
                $this->installBundledPhotos($villa);
            }

            if ($item['kode_prefix'] === 'DPL') {
                $year = now('Asia/Jakarta')->year;
                PriceOverride::query()->firstOrCreate(
                    [
                        'villa_id' => $villa->id,
                        'tanggal_mulai' => "{$year}-12-24",
                        'tanggal_selesai' => ($year + 1).'-01-02',
                    ],
                    [
                        'harga' => 3100000,
                        'min_malam' => 2,
                        'catatan' => 'Tarif Peak Season Natal & Tahun Baru',
                    ]
                );
            }
        }

        Cache::forget(Setting::ALL_CACHE_KEY);
    }

    private function installBundledPhotos(Villa $villa): void
    {
        $bundleDir = database_path('seeders/assets');

        foreach ([1, 2] as $num) {
            $srcLarge = "{$bundleDir}/{$villa->slug}-{$num}.webp";
            $srcThumb = "{$bundleDir}/{$villa->slug}-{$num}-thumb.webp";

            if (! is_file($srcLarge) || ! is_file($srcThumb)) {
                continue;
            }

            $relLarge = "villas/{$villa->id}/{$villa->slug}-{$num}.webp";
            $relThumb = "villas/{$villa->id}/{$villa->slug}-{$num}-thumb.webp";

            Storage::disk('public')->put($relLarge, (string) file_get_contents($srcLarge));
            Storage::disk('public')->put($relThumb, (string) file_get_contents($srcThumb));

            VillaPhoto::query()->create([
                'villa_id' => $villa->id,
                'path' => $relLarge,
                'thumb_path' => $relThumb,
                'alt_text' => $villa->nama,
                'urutan' => $num,
                'is_cover' => $num === 1,
            ]);
        }
    }
}
