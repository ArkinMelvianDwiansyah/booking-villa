<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Enums\VillaStatus;
use App\Models\Booking;
use App\Models\BookingNight;
use App\Models\Guest;
use App\Models\GuestDocument;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\Villa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FoundationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_timezone_locale_and_all_15_core_tables_exist(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
        $this->assertFalse((bool) config('filesystems.disks.local.serve'));

        $tables = [
            'users',
            'villas',
            'villa_photos',
            'amenities',
            'villa_amenity',
            'villa_reviews',
            'price_overrides',
            'date_blocks',
            'guests',
            'bookings',
            'booking_nights',
            'payments',
            'guest_documents',
            'settings',
            'activity_logs',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ditemukan.");
        }
    }

    public function test_booking_nights_unique_constraint_prevents_double_booking_and_hard_delete_frees_date(): void
    {
        $villa = Villa::query()->create([
            'nama' => 'Villa Uji',
            'slug' => 'villa-uji',
            'harga_weekday' => 900000,
            'harga_weekend' => 1300000,
            'hari_weekend' => [5, 6],
            'status' => VillaStatus::Aktif,
        ]);

        $bookingA = Booking::query()->create([
            'draft_token' => 'DRF-TEST01',
            'villa_id' => $villa->id,
            'checkin_date' => '2026-12-20',
            'checkout_date' => '2026-12-22',
            'malam' => 2,
            'jumlah_tamu' => 4,
            'status' => BookingStatus::Terkonfirmasi,
            'status_pembayaran' => PaymentStatus::Dp,
            'sumber' => 'web',
            'harga_sewa_snapshot' => 1800000,
            'biaya_admin' => 25000,
            'total' => 1825000,
            'dp_nominal' => 500000,
            'deposit_status' => DepositStatus::TidakAda,
        ]);

        $bookingB = Booking::query()->create([
            'draft_token' => 'DRF-TEST02',
            'villa_id' => $villa->id,
            'checkin_date' => '2026-12-21',
            'checkout_date' => '2026-12-23',
            'malam' => 2,
            'jumlah_tamu' => 2,
            'status' => BookingStatus::Draft,
            'status_pembayaran' => PaymentStatus::Belum,
            'sumber' => 'web',
            'harga_sewa_snapshot' => 1800000,
            'biaya_admin' => 25000,
            'total' => 1825000,
            'dp_nominal' => 500000,
            'deposit_status' => DepositStatus::TidakAda,
        ]);

        BookingNight::query()->create([
            'booking_id' => $bookingA->id,
            'villa_id' => $villa->id,
            'tanggal' => '2026-12-21',
            'harga' => 900000,
        ]);

        // Upaya mengunci malam yang sama untuk booking B harus ditolak oleh UNIQUE index
        try {
            BookingNight::query()->create([
                'booking_id' => $bookingB->id,
                'villa_id' => $villa->id,
                'tanggal' => '2026-12-21',
                'harga' => 900000,
            ]);
            $this->fail('Seharusnya gagal karena melanggar UNIQUE (villa_id, tanggal).');
        } catch (QueryException $e) {
            $this->assertSame('23000', $e->getCode());
        }

        // Hard-delete malam booking A membebaskan tanggal untuk booking B
        $bookingA->nights()->delete();

        $nightB = BookingNight::query()->create([
            'booking_id' => $bookingB->id,
            'villa_id' => $villa->id,
            'tanggal' => '2026-12-21',
            'harga' => 900000,
        ]);

        $this->assertDatabaseHas('booking_nights', ['id' => $nightB->id, 'booking_id' => $bookingB->id]);
    }

    public function test_mysql_check_constraint_rejects_checkout_before_or_equal_checkin(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Khusus pengujian CHECK constraint MySQL 8.');
        }

        $villa = Villa::query()->create([
            'nama' => 'Villa Check',
            'slug' => 'villa-check',
            'harga_weekday' => 800000,
            'harga_weekend' => 1000000,
            'hari_weekend' => [5, 6],
            'status' => VillaStatus::Aktif,
        ]);

        $this->expectException(QueryException::class);

        Booking::query()->create([
            'draft_token' => 'DRF-BAD001',
            'villa_id' => $villa->id,
            'checkin_date' => '2026-12-22',
            'checkout_date' => '2026-12-22',
            'malam' => 1,
            'jumlah_tamu' => 2,
            'status' => BookingStatus::Draft,
            'status_pembayaran' => PaymentStatus::Belum,
            'sumber' => 'web',
            'harga_sewa_snapshot' => 800000,
            'biaya_admin' => 25000,
            'total' => 825000,
            'dp_nominal' => 250000,
            'deposit_status' => DepositStatus::TidakAda,
        ]);
    }

    public function test_rental_payment_calculation_excludes_security_deposit(): void
    {
        $villa = Villa::query()->create([
            'nama' => 'Villa Deposit',
            'slug' => 'villa-deposit',
            'harga_weekday' => 1000000,
            'harga_weekend' => 1200000,
            'hari_weekend' => [5, 6],
            'status' => VillaStatus::Aktif,
        ]);

        $booking = Booking::query()->create([
            'draft_token' => 'DRF-DEP001',
            'villa_id' => $villa->id,
            'checkin_date' => '2026-12-25',
            'checkout_date' => '2026-12-26',
            'malam' => 1,
            'jumlah_tamu' => 4,
            'status' => BookingStatus::Terkonfirmasi,
            'status_pembayaran' => PaymentStatus::Dp,
            'sumber' => 'web',
            'harga_sewa_snapshot' => 1000000,
            'biaya_tambahan' => 100000,
            'biaya_admin' => 25000,
            'total' => 1125000,
            'dp_nominal' => 400000,
            'deposit_nominal' => 300000,
            'deposit_status' => DepositStatus::Dititip,
        ]);

        Payment::query()->create([
            'booking_id' => $booking->id,
            'jenis' => PaymentType::Dp,
            'nominal' => 400000,
            'tanggal_bayar' => '2026-12-10',
        ]);
        Payment::query()->create([
            'booking_id' => $booking->id,
            'jenis' => PaymentType::DepositMasuk,
            'nominal' => 300000,
            'tanggal_bayar' => '2026-12-25',
        ]);

        $booking->load('payments');
        $this->assertSame(400000, $booking->totalPaidRental());
        $this->assertSame(725000, $booking->remainingBalance());
    }

    public function test_encrypted_settings_and_rbac_policies_enforce_owner_vs_admin(): void
    {
        Setting::setValue('telegram_bot_token', '123456:SECRET_TOKEN', encrypted: true);

        $raw = DB::table('settings')->where('key', 'telegram_bot_token')->value('value');
        $this->assertNotSame('123456:SECRET_TOKEN', $raw);
        $this->assertSame('123456:SECRET_TOKEN', Setting::getValue('telegram_bot_token'));

        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();
        $villa = Villa::query()->create([
            'nama' => 'Villa RBAC',
            'slug' => 'villa-rbac',
            'harga_weekday' => 900000,
            'harga_weekend' => 1100000,
            'hari_weekend' => [5, 6],
            'status' => VillaStatus::Aktif,
        ]);
        $guest = Guest::query()->create(['nama' => 'Budi', 'wa_number' => '6281234567890']);
        $doc = GuestDocument::query()->create([
            'guest_id' => $guest->id,
            'jenis' => 'ktp',
            'path' => 'ktp/1/test.enc',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('delete', $doc));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $doc));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $doc));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $villa));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $villa));
        $this->assertTrue(Gate::forUser($owner)->allows('manage', Setting::class));
        $this->assertFalse(Gate::forUser($admin)->allows('manage', Setting::class));
    }

    public function test_database_seeder_and_password_reset_command_and_security_headers(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'owner@villadieng.local', 'role' => UserRole::Owner->value]);
        $this->assertSame(10, DB::table('amenities')->count());
        $this->assertSame(3, Villa::query()->count());
        $this->assertNotEmpty(Setting::getValue('wa_template_guest'));
        $this->assertNotEmpty(Setting::getValue('wa_template_b12'));

        $this->artisan('app:reset-password', [
            'email' => 'owner@villadieng.local',
            '--password' => 'NewSecret123!',
        ])->assertSuccessful();

        $owner = User::query()->where('email', 'owner@villadieng.local')->firstOrFail();
        $this->assertTrue(Hash::check('NewSecret123!', $owner->password));

        $response = $this->get('/');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
