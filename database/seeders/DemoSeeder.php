<?php

namespace Database\Seeders;

use App\Enums\VillaStatus;
use App\Models\Amenity;
use App\Models\PriceOverride;
use App\Models\User;
use App\Models\Villa;
use App\Models\VillaPhoto;
use App\Models\VillaReview;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('role', 'owner')->first();
        $amenityIds = Amenity::query()->pluck('id', 'nama');

        $villasData = [
            [
                'nama' => 'Villa Edelweiss Dieng',
                'slug' => 'villa-edelweiss-dieng',
                'deskripsi' => 'Villa kayu hangat bergaya modern tropis dengan pemandangan langsung ke perbukitan Sikunir dan kabut pagi Dieng. Cocok untuk liburan keluarga maupun rombongan kecil yang menginginkan kenyamanan penuh dalam satu unit utuh.',
                'alamat' => 'Jl. Raya Dieng KM 26, Kejajar, Wonosobo, Jawa Tengah',
                'plus_code' => 'QW24+8X Dieng',
                'latitude' => -7.2067100,
                'longitude' => 109.9142300,
                'kapasitas_tamu' => 8,
                'jumlah_kamar' => 3,
                'jumlah_kamar_mandi' => 2,
                'jam_checkin' => '14:00:00',
                'jam_checkout' => '12:00:00',
                'aturan' => "Check-in mulai pukul 14.00 WIB, check-out maksimal pukul 12.00 WIB.\nDilarang merokok di dalam kamar tidur.\nMenjaga ketenangan lingkungan setelah pukul 22.00 WIB.",
                'faq' => [
                    ['q' => 'Apakah tersedia air hangat di semua kamar mandi?', 'a' => 'Ya, seluruh kamar mandi dilengkapi water heater 24 jam.'],
                    ['q' => 'Apakah bisa menambah extra bed?', 'a' => 'Bisa, silakan tulis di catatan booking untuk konfirmasi tarif tambahan lewat WhatsApp.'],
                ],
                'harga_weekday' => 900000,
                'harga_weekend' => 1300000,
                'hari_weekend' => [5, 6],
                'min_malam' => 1,
                'deposit_nominal' => 300000,
                'deposit_catatan' => 'Jaminan kerusakan Rp 300.000 dititipkan saat check-in dan dikembalikan penuh saat check-out apabila kondisi villa aman.',
                'kode_prefix' => 'DNG',
                'status' => VillaStatus::Aktif,
                'is_featured' => true,
                'urutan' => 1,
                'palette' => [46, 74, 62],
                'amenities' => ['Water Heater / Air Hangat', 'Wi-Fi Cepat', 'Dapur Lengkap', 'Alat BBQ', 'View Pegunungan', 'Parkir Luas'],
                'reviews' => [
                    ['nama_tamu' => 'Andi Pratama', 'rating' => 5, 'komentar' => 'Villanya bersih, air hangat lancar banget untuk udara Dieng yang dingin, dan view pagi dari balkon luar biasa.', 'sumber' => 'Google', 'is_featured' => true],
                    ['nama_tamu' => 'Rina Kusuma', 'rating' => 5, 'komentar' => 'Respon admin cepat, proses booking jelas dari awal karena harga sudah terlihat di kalender.', 'sumber' => 'WhatsApp', 'is_featured' => true],
                    ['nama_tamu' => 'Fajar Wibowo', 'rating' => 5, 'komentar' => 'Ruang keluarganya hangat sekali saat kabut sore turun. Peralatan dapur dan BBQ lengkap, cocok bawa orang tua.', 'sumber' => 'Google', 'is_featured' => false],
                ],
            ],
            [
                'nama' => 'Villa Arjuna Panorama',
                'slug' => 'villa-arjuna-panorama',
                'deskripsi' => 'Villa berkapasitas besar dekat kompleks Candi Arjuna dengan ruang keluarga luas, area BBQ privat, dan parkir untuk 3 mobil.',
                'alamat' => 'Desa Dieng Kulon, Batur, Banjarnegara, Jawa Tengah',
                'plus_code' => 'QW33+4M Dieng',
                'latitude' => -7.2051200,
                'longitude' => 109.9069800,
                'kapasitas_tamu' => 12,
                'jumlah_kamar' => 4,
                'jumlah_kamar_mandi' => 3,
                'jam_checkin' => '14:00:00',
                'jam_checkout' => '12:00:00',
                'aturan' => "Check-in mulai pukul 14.00 WIB, check-out maksimal pukul 12.00 WIB.\nTidak diperkenankan membawa hewan peliharaan.",
                'faq' => [
                    ['q' => 'Berapa jarak ke Candi Arjuna?', 'a' => 'Sekitar 5 menit berkendara dari lokasi villa.'],
                ],
                'harga_weekday' => 1250000,
                'harga_weekend' => 1750000,
                'hari_weekend' => [5, 6],
                'min_malam' => 1,
                'deposit_nominal' => 500000,
                'deposit_catatan' => 'Jaminan kerusakan Rp 500.000 dititipkan saat check-in dan dikembalikan saat check-out.',
                'kode_prefix' => 'ARJ',
                'status' => VillaStatus::Aktif,
                'is_featured' => true,
                'urutan' => 2,
                'palette' => [92, 68, 51],
                'amenities' => ['Water Heater / Air Hangat', 'Wi-Fi Cepat', 'Dapur Lengkap', 'Alat BBQ', 'Smart TV', 'Parkir Luas', 'Ruang Keluarga'],
                'reviews' => [
                    ['nama_tamu' => 'Budi Santoso', 'rating' => 5, 'komentar' => 'Muat untuk keluarga besar kami 10 orang, ruang tengahnya nyaman sekali untuk kumpul malam sambil BBQ.', 'sumber' => 'Google', 'is_featured' => true],
                    ['nama_tamu' => 'Dewi Anggraini', 'rating' => 5, 'komentar' => 'Parkirnya lega masuk 3 mobil, dekat sekali ke Candi Arjuna. Anak-anak senang main di teras depan yang luas.', 'sumber' => 'Google', 'is_featured' => true],
                    ['nama_tamu' => 'Hendra Wijaya', 'rating' => 5, 'komentar' => 'Kamar tidur bersih dan selimutnya tebal, tidak kedinginan meski suhu malam Dieng turun di bawah 14 derajat.', 'sumber' => 'WhatsApp', 'is_featured' => false],
                ],
            ],
            [
                'nama' => 'Villa Sikunir Cabin',
                'slug' => 'villa-sikunir-cabin',
                'deskripsi' => 'Kabin kayu estetik nan tenang untuk pasangan atau keluarga kecil yang ingin mengejar golden sunrise Sikunir tanpa macet.',
                'alamat' => 'Desa Sembungan, Kejajar, Wonosobo, Jawa Tengah',
                'plus_code' => 'PVW9+2Q Sembungan',
                'latitude' => -7.2348200,
                'longitude' => 109.9211500,
                'kapasitas_tamu' => 4,
                'jumlah_kamar' => 2,
                'jumlah_kamar_mandi' => 1,
                'jam_checkin' => '14:00:00',
                'jam_checkout' => '12:00:00',
                'aturan' => "Check-in mulai pukul 14.00 WIB, check-out maksimal pukul 12.00 WIB.\nJaga kebersihan area dapur dan teras.",
                'faq' => [
                    ['q' => 'Apakah akses jalan muat mobil MPV?', 'a' => 'Ya, akses jalan cor beton muat mobil MPV hingga halaman parkir kabin.'],
                ],
                'harga_weekday' => 650000,
                'harga_weekend' => 950000,
                'hari_weekend' => [5, 6],
                'min_malam' => 1,
                'deposit_nominal' => null,
                'deposit_catatan' => null,
                'kode_prefix' => 'SKN',
                'status' => VillaStatus::Aktif,
                'is_featured' => true,
                'urutan' => 3,
                'palette' => [61, 82, 102],
                'amenities' => ['Water Heater / Air Hangat', 'Wi-Fi Cepat', 'Balkon / Teras Sunrise', 'View Pegunungan', 'Pemanas Ruangan / Perapian'],
                'reviews' => [
                    ['nama_tamu' => 'Nadia Maharani', 'rating' => 5, 'komentar' => 'Kabinnya estetik dan sangat hangat, pagi hari tinggal jalan sebentar menuju spot sunrise.', 'sumber' => 'Google', 'is_featured' => true],
                    ['nama_tamu' => 'Dimas Saputra', 'rating' => 5, 'komentar' => 'Bangun subuh langsung lihat lautan awan dari jendela loteng. Check-in jam 14.00 tepat waktu dan unit wangi.', 'sumber' => 'Google', 'is_featured' => true],
                    ['nama_tamu' => 'Siti Rahmawati', 'rating' => 5, 'komentar' => 'Pas sekali untuk liburan singkat pasangan atau keluarga kecil. Akses jalan cor beton mulus sampai halaman kabin.', 'sumber' => 'WhatsApp', 'is_featured' => false],
                ],
            ],
        ];

        $year = now('Asia/Jakarta')->year;

        foreach ($villasData as $data) {
            $palette = $data['palette'];
            $amenityNames = $data['amenities'];
            $reviews = $data['reviews'];
            unset($data['palette'], $data['amenities'], $data['reviews']);

            $villa = Villa::query()->updateOrCreate(['slug' => $data['slug']], $data);

            $syncIds = collect($amenityNames)
                ->map(fn (string $name) => $amenityIds[$name] ?? null)
                ->filter()
                ->values()
                ->all();
            $villa->amenities()->sync($syncIds);

            if ($villa->photos()->count() === 0) {
                $installedFromBundle = $this->installBundledPhotos($villa, $palette);
                if (! $installedFromBundle) {
                    [$largePath, $thumbPath] = $this->generatePlaceholderWebp($villa->slug, $palette);
                    VillaPhoto::query()->create([
                        'villa_id' => $villa->id,
                        'path' => $largePath,
                        'thumb_path' => $thumbPath,
                        'alt_text' => "Tampak depan {$villa->nama}",
                        'urutan' => 1,
                        'is_cover' => true,
                    ]);
                }
            }

            // Override musim ramai akhir tahun dengan minimal 2 malam
            PriceOverride::query()->firstOrCreate(
                [
                    'villa_id' => $villa->id,
                    'tanggal_mulai' => "{$year}-12-24",
                    'tanggal_selesai' => "{$year}-12-31",
                ],
                [
                    'harga' => (int) round($villa->harga_weekend * 1.45),
                    'min_malam' => 2,
                    'catatan' => 'Musim Libur Natal & Tahun Baru',
                ]
            );

            if ($villa->reviews()->count() === 0) {
                foreach ($reviews as $idx => $rev) {
                    VillaReview::query()->create([
                        'villa_id' => $villa->id,
                        'nama_tamu' => $rev['nama_tamu'],
                        'rating' => $rev['rating'],
                        'komentar' => $rev['komentar'],
                        'sumber' => $rev['sumber'],
                        'tanggal_menginap' => now('Asia/Jakarta')->subDays(15 + ($idx * 12))->toDateString(),
                        'is_featured' => $rev['is_featured'],
                        'is_published' => true,
                        'urutan' => $idx + 1,
                        'created_by' => $owner?->id,
                    ]);
                }
            }
        }
    }

    private function installBundledPhotos(Villa $villa, array $fallbackPalette): bool
    {
        $bundleDir = database_path('seeders/assets');
        $altLabels = [
            1 => "Tampak arsitektur {$villa->nama}",
            2 => "Interior & ruang istirahat {$villa->nama}",
        ];
        $created = 0;

        foreach ([1, 2] as $num) {
            $srcLarge = "{$bundleDir}/{$villa->slug}-{$num}.webp";
            $srcThumb = "{$bundleDir}/{$villa->slug}-{$num}-thumb.webp";

            if (! is_file($srcLarge) || ! is_file($srcThumb)) {
                continue;
            }

            $relLarge = "villas/demo/{$villa->slug}-{$num}.webp";
            $relThumb = "villas/demo/{$villa->slug}-{$num}-thumb.webp";
            Storage::disk('public')->put($relLarge, (string) file_get_contents($srcLarge));
            Storage::disk('public')->put($relThumb, (string) file_get_contents($srcThumb));

            VillaPhoto::query()->create([
                'villa_id' => $villa->id,
                'path' => $relLarge,
                'thumb_path' => $relThumb,
                'alt_text' => $altLabels[$num] ?? $villa->nama,
                'urutan' => $num,
                'is_cover' => $num === 1,
            ]);
            $created++;
        }

        if ($created > 0) {
            return true;
        }

        unset($fallbackPalette);

        return false;
    }

    /**
     * Membuat foto placeholder WebP asli via GD untuk development/staging bila aset bundle belum ada.
     *
     * @param  array{0:int,1:int,2:int}  $rgb
     * @return array{0:string,1:string}
     */
    private function generatePlaceholderWebp(string $slug, array $rgb): array
    {
        $largeRel = "villas/demo/{$slug}-cover.webp";
        $thumbRel = "villas/demo/{$slug}-cover-thumb.webp";

        $this->writeSolidGradientWebp($largeRel, 1200, 900, $rgb);
        $this->writeSolidGradientWebp($thumbRel, 640, 480, $rgb);

        return [$largeRel, $thumbRel];
    }

    /**
     * @param  array{0:int,1:int,2:int}  $rgb
     */
    private function writeSolidGradientWebp(string $relativePath, int $w, int $h, array $rgb): void
    {
        $img = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $ratio = $y / max(1, $h - 1);
            $r = (int) min(255, $rgb[0] + round($ratio * 70));
            $g = (int) min(255, $rgb[1] + round($ratio * 60));
            $b = (int) min(255, $rgb[2] + round($ratio * 45));
            $color = imagecolorallocate($img, $r, $g, $b);
            imageline($img, 0, $y, $w, $y, $color);
        }

        ob_start();
        imagewebp($img, null, 82);
        $bytes = ob_get_clean();
        imagedestroy($img);

        Storage::disk('public')->put($relativePath, (string) $bytes);
    }
}
