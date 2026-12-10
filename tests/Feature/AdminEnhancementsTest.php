<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\DateBlock;
use App\Models\Setting;
use App\Models\User;
use App\Models\Villa;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_booking_create_renders_calendar_specs_and_blocks_maintenance_dates(): void
    {
        $this->seed(SettingSeeder::class);

        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $villa = Villa::query()->create([
            'nama' => 'Villa Dieng Horizon',
            'slug' => 'villa-dieng-horizon',
            'deskripsi' => 'Villa keluarga nyaman dengan pemandangan pegunungan.',
            'alamat' => 'Dieng Wetan',
            'kapasitas_tamu' => 6,
            'jumlah_kamar' => 3,
            'jumlah_kamar_mandi' => 2,
            'harga_weekday' => 850000,
            'harga_weekend' => 1150000,
            'hari_weekend' => [5, 6],
            'min_malam' => 1,
            'status' => 'aktif',
            'urutan' => 1,
        ]);

        $checkin = now('Asia/Jakarta')->addDays(10)->toDateString();
        $checkout = now('Asia/Jakarta')->addDays(12)->toDateString();

        DateBlock::query()->create([
            'villa_id' => $villa->id,
            'tanggal_mulai' => $checkin,
            'tanggal_selesai' => now('Asia/Jakarta')->addDays(11)->toDateString(),
            'alasan' => 'perawatan',
            'catatan' => 'Pembersihan menyeluruh',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bookings.create'))
            ->assertOk()
            ->assertSee('Kalender Ketersediaan')
            ->assertSee('Villa Dieng Horizon')
            ->assertSee('Perkecil Sidebar')
            ->assertSee('admin-tour-spotlight')
            ->assertSee('Panduan &amp; Tur', false);

        $this->actingAs($admin)
            ->post(route('admin.bookings.store'), [
                'villa_id' => $villa->id,
                'checkin_date' => $checkin,
                'checkout_date' => $checkout,
                'jumlah_tamu' => 4,
                'nama' => 'Budi Santoso',
                'wa_number' => '081234567890',
                'sumber' => 'manual',
                'biaya_admin' => 25000,
            ])
            ->assertSessionHasErrors('booking');
    }

    public function test_owner_settings_supports_logos_repeater_banks_map_pin_and_social_links(): void
    {
        $this->seed(SettingSeeder::class);
        Storage::fake('public');

        $owner = User::factory()->create([
            'role' => UserRole::Owner,
            'is_active' => true,
        ]);

        $darkLogo = UploadedFile::fake()->image('logo-dark.png', 240, 80);
        $lightLogo = UploadedFile::fake()->image('logo-light.png', 240, 80);
        $favicon = UploadedFile::fake()->image('favicon-custom.png', 64, 64);

        $response = $this->actingAs($owner)->put(route('admin.settings.update'), [
            'site_name' => 'Villa Dieng Heritage',
            'site_tagline' => 'Nyaman untuk keluarga di puncak Dieng',
            'site_address' => 'Jl. Raya Dieng Wetan Km 2',
            'site_latitude' => '-7.205120',
            'site_longitude' => '109.918230',
            'wa_global' => '089680551957',
            'instagram_url' => 'https://instagram.com/villadiengheritage',
            'facebook_url' => 'https://facebook.com/villadiengheritage',
            'x_url' => 'https://x.com/villadieng',
            'tiktok_url' => 'https://tiktok.com/@villadieng',
            'youtube_url' => 'https://youtube.com/@villadieng',
            'logo_dark' => $darkLogo,
            'logo_light' => $lightLogo,
            'favicon' => $favicon,
            'bank_accounts' => [
                ['bank' => 'BCA', 'number' => '1122334455', 'holder' => 'Owner Heritage'],
                ['bank' => 'Mandiri', 'number' => '9988776655', 'holder' => 'Owner Heritage'],
            ],
            'biaya_admin_default' => 25000,
            'dp_mode' => 'persen',
            'dp_value' => 30,
            'batas_pelunasan_hari' => 7,
            'batas_reschedule_hari' => 7,
            'batas_batal_hari' => 7,
            'kode_prefix_default' => 'VDH',
            'wa_template_guest' => Setting::getValue('wa_template_guest'),
            ...collect(range(1, 12))->mapWithKeys(fn ($i) => ["wa_template_b{$i}" => Setting::getValue("wa_template_b{$i}")])->all(),
        ]);

        $response->assertSessionHasNoErrors();

        $darkPath = (string) Setting::getValue('site_logo_dark_path');
        $lightPath = (string) Setting::getValue('site_logo_light_path');
        $faviconPath = (string) Setting::getValue('site_favicon_path');

        $this->assertNotEmpty($darkPath);
        $this->assertNotEmpty($lightPath);
        $this->assertNotEmpty($faviconPath);
        Storage::disk('public')->assertExists($darkPath);
        Storage::disk('public')->assertExists($lightPath);
        Storage::disk('public')->assertExists($faviconPath);

        $banks = json_decode((string) Setting::getValue('bank_accounts'), true);
        $this->assertCount(2, $banks);
        $this->assertSame('Mandiri', $banks[1]['bank']);

        // Pastikan titik koordinat peta & sosmed tampil di halaman publik (/kontak & footer)
        $this->get(route('pages.contact'))
            ->assertOk()
            ->assertSee('-7.205120%2C109.918230')
            ->assertSee('https://facebook.com/villadiengheritage')
            ->assertSee('https://tiktok.com/@villadieng')
            ->assertSee($darkPath)
            ->assertSee($faviconPath);
    }

    public function test_tutorial_page_and_sidebar_controls_render_for_admin_and_owner(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tutorial'))
            ->assertOk()
            ->assertSee('Panduan Lengkap Operasional')
            ->assertSee('Mulai Tur Cepat Interaktif (7 Langkah)')
            ->assertSee('Keluar');
    }

    public function test_redesigned_villa_create_and_edit_pages_render_and_save_structured_data(): void
    {
        $owner = User::factory()->create([
            'role' => UserRole::Owner,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('admin.villas.create'))
            ->assertOk()
            ->assertSee('1. Informasi Dasar Villa')
            ->assertSee('4. Alamat &amp; Titik Peta Villa', false)
            ->assertSee('Pratinjau Kartu Villa')
            ->assertSee('+ Tambah FAQ');

        $this->actingAs($owner)
            ->post(route('admin.villas.store'), [
                'nama' => 'Villa Prau Mist',
                'deskripsi' => 'Villa hangat menghadap sunrise Prau.',
                'alamat' => 'Dieng Kulon, Batur',
                'latitude' => '-7.204400',
                'longitude' => '109.914500',
                'kapasitas_tamu' => 8,
                'jumlah_kamar' => 3,
                'jumlah_kamar_mandi' => 2,
                'jam_checkin' => '14:00',
                'jam_checkout' => '12:00',
                'min_malam' => 1,
                'harga_weekday' => 1100000,
                'harga_weekend' => 1450000,
                'hari_weekend' => [5, 6],
                'kode_prefix' => 'VPM',
                'faq_raw' => "Ada water heater?|Ya tersedia 24 jam.",
                'status' => 'aktif',
                'urutan' => 1,
            ])
            ->assertSessionHasNoErrors();

        $villa = Villa::query()->where('nama', 'Villa Prau Mist')->firstOrFail();
        $this->assertSame('-7.2044000', (string) $villa->latitude);
        $this->assertCount(1, $villa->faq);

        $this->actingAs($owner)
            ->get(route('admin.villas.edit', $villa))
            ->assertOk()
            ->assertSee('Pratinjau Kartu Villa')
            ->assertSee('Simpan Perubahan Villa');
    }

    public function test_booking_pages_connect_bank_accounts_from_settings_and_render_file_upload_preview(): void
    {
        $this->seed(SettingSeeder::class);
        Storage::fake('local');

        Setting::setValue('bank_accounts', [
            ['bank' => 'BCA', 'number' => '1234567890', 'holder' => 'Pengelola Villa Dieng'],
            ['bank' => 'Mandiri', 'number' => '8889990001', 'holder' => 'Owner Dieng'],
        ]);

        $owner = User::factory()->create([
            'role' => UserRole::Owner,
            'is_active' => true,
        ]);

        $villa = Villa::query()->create([
            'nama' => 'Villa Arjuna Test',
            'slug' => 'villa-arjuna-test',
            'deskripsi' => 'Villa nyaman.',
            'alamat' => 'Dieng Wetan',
            'kapasitas_tamu' => 6,
            'jumlah_kamar' => 2,
            'jumlah_kamar_mandi' => 2,
            'harga_weekday' => 1000000,
            'harga_weekend' => 1300000,
            'hari_weekend' => [5, 6],
            'min_malam' => 1,
            'status' => 'aktif',
            'urutan' => 1,
        ]);

        $expectedBankBca = 'BCA — 1234567890 (a.n. Pengelola Villa Dieng)';
        $expectedBankMandiri = 'Mandiri — 8889990001 (a.n. Owner Dieng)';

        // 1. Booking Manual memuat rekening dari Pengaturan
        $this->actingAs($owner)
            ->get(route('admin.bookings.create'))
            ->assertOk()
            ->assertSee($expectedBankBca)
            ->assertSee($expectedBankMandiri);

        // 2. Buat booking manual terkonfirmasi dengan rekening terpilih
        $checkin = now('Asia/Jakarta')->addDays(20)->toDateString();
        $checkout = now('Asia/Jakarta')->addDays(22)->toDateString();

        $this->actingAs($owner)
            ->post(route('admin.bookings.store'), [
                'villa_id' => $villa->id,
                'checkin_date' => $checkin,
                'checkout_date' => $checkout,
                'jumlah_tamu' => 4,
                'nama' => 'Arkin Uji',
                'wa_number' => '081234567899',
                'sumber' => 'manual',
                'biaya_admin' => 25000,
                'confirm_dp' => '1',
                'dp_paid_nominal' => 600000,
                'rekening_tujuan' => $expectedBankBca,
                'issue_code' => '1',
            ])
            ->assertSessionHasNoErrors();

        $booking = Booking::query()->latest('id')->firstOrFail();

        // 3. Halaman detail booking menampilkan dropdown rekening + upload pratinjau rapi
        $this->actingAs($owner)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee($expectedBankBca)
            ->assertSee($expectedBankMandiri)
            ->assertSee('Pilih atau seret file ke sini')
            ->assertSee('adminFileUpload');

        // 4. Catat pelunasan dengan bukti transfer + rekening Mandiri -> tombol Pratinjau Bukti tampil
        $proofFile = UploadedFile::fake()->image('bukti-lunas.jpg', 400, 600);
        $this->actingAs($owner)
            ->post(route('admin.bookings.payments.store', $booking), [
                'jenis' => 'pelunasan',
                'nominal' => 1425000,
                'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
                'rekening_tujuan' => $expectedBankMandiri,
                'catatan' => 'Pelunasan via Mandiri',
                'bukti' => $proofFile,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee($expectedBankMandiri)
            ->assertSee('Pratinjau Bukti');

        // 5. Simpan Catatan Internal -> isi catatan tampil di box catatan aktif & Riwayat Perubahan Booking
        $this->actingAs($owner)
            ->patch(route('admin.bookings.note.update', $booking), [
                'catatan_internal' => 'Client sudah tefollowup via WA',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Isi Catatan: Client sudah tefollowup via WA')
            ->assertSee('Client sudah tefollowup via WA');

        // 6. Halaman profil tamu menampilkan dropzone KTP rapi + pratinjau
        $this->actingAs($owner)
            ->get(route('admin.guests.show', $booking->guest))
            ->assertOk()
            ->assertSee('Pilih atau seret file ke sini')
            ->assertSee('Pratinjau KTP Tamu');

        // 7. Quote API menandai is_weekend dengan akurat untuk malam Jumat/Sabtu
        $this->postJson('/api/quote', [
            'villa_slug' => $villa->slug,
            'checkin_date' => '2027-01-14', // Kamis (Weekday)
            'checkout_date' => '2027-01-16', // checkout Sabtu -> malam Kamis + Jumat (Weekend)
            'jumlah_tamu' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('nights.0.is_weekend', false)
            ->assertJsonPath('nights.1.is_weekend', true);
    }
}
