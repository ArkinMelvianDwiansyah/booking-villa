<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\VillaStatus;
use App\Jobs\SendTelegramNewDraftJob;
use App\Models\Booking;
use App\Models\BookingNight;
use App\Models\DateBlock;
use App\Models\PriceOverride;
use App\Models\Setting;
use App\Models\Villa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_render_and_conditional_tracking_works(): void
    {
        $this->get('/')->assertOk()->assertSee('Villa Edelweiss Dieng')->assertDontSee('connect.facebook.net');
        $this->get('/villa')->assertOk()->assertSee('Katalog Villa Dieng');
        $this->get('/villa/villa-edelweiss-dieng')->assertOk()->assertSee('Kalender Ketersediaan')->assertSee('LodgingBusiness');
        $this->get('/tentang')->assertOk();
        $this->get('/kontak')->assertOk();
        $this->get('/kebijakan')->assertOk()->assertSee('Kebijakan Privasi');
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        // Aktifkan Meta Pixel & GA4
        Setting::setValue('meta_pixel_id', '9988776655');
        Setting::setValue('ga4_measurement_id', 'G-TEST12345');

        $this->get('/villa/villa-edelweiss-dieng')
            ->assertOk()
            ->assertSee('9988776655')
            ->assertSee('G-TEST12345')
            ->assertSee('ViewContent');
    }

    public function test_catalog_date_filter_and_quote_validation_enforce_locks_and_min_nights(): void
    {
        $villa = Villa::query()->where('slug', 'villa-edelweiss-dieng')->firstOrFail();
        $checkin = now('Asia/Jakarta')->addDays(10)->toDateString();
        $midNight = now('Asia/Jakarta')->addDays(11)->toDateString();
        $checkout = now('Asia/Jakarta')->addDays(13)->toDateString();

        // Kunci tanggal tengah via BookingNight
        $lockedBooking = Booking::query()->create([
            'draft_token' => 'DRF-LCK001',
            'villa_id' => $villa->id,
            'checkin_date' => $midNight,
            'checkout_date' => now('Asia/Jakarta')->addDays(12)->toDateString(),
            'malam' => 1,
            'jumlah_tamu' => 2,
            'status' => BookingStatus::Terkonfirmasi,
            'status_pembayaran' => PaymentStatus::Dp,
            'sumber' => 'manual',
            'harga_sewa_snapshot' => 900000,
            'biaya_admin' => 25000,
            'total' => 925000,
            'dp_nominal' => 300000,
        ]);

        BookingNight::query()->create([
            'booking_id' => $lockedBooking->id,
            'villa_id' => $villa->id,
            'tanggal' => $midNight,
            'harga' => 900000,
        ]);

        // Katalog dengan tanggal bentrok menandai Edelweiss tidak tersedia, villa lain tersedia
        $this->get("/villa?checkin={$checkin}&checkout={$checkout}")
            ->assertOk()
            ->assertSee('Tidak tersedia pada tanggal ini');

        // Quote menabrak malam terkunci di tengah rentang harus ditolak 422
        $this->postJson('/api/quote', [
            'villa_slug' => $villa->slug,
            'checkin_date' => $checkin,
            'checkout_date' => $checkout,
            'jumlah_tamu' => 4,
        ])->assertStatus(422);

        // Quote melewati kapasitas standar pada tanggal kosong tetap diizinkan + memberi capacity_warning
        $freeStart = now('Asia/Jakarta')->addDays(20)->toDateString();
        $freeEnd = now('Asia/Jakarta')->addDays(22)->toDateString();

        $this->postJson('/api/quote', [
            'villa_slug' => $villa->slug,
            'checkin_date' => $freeStart,
            'checkout_date' => $freeEnd,
            'jumlah_tamu' => 15, // > kapasitas 8
        ])->assertOk()
            ->assertJsonPath('over_capacity', true)
            ->assertJsonPath('malam', 2);

        // Min malam override periode: 1 malam pada periode min_malam=2 ditolak
        $ovStart = now('Asia/Jakarta')->addDays(40)->toDateString();
        $ovEnd = now('Asia/Jakarta')->addDays(45)->toDateString();
        PriceOverride::query()->create([
            'villa_id' => $villa->id,
            'tanggal_mulai' => $ovStart,
            'tanggal_selesai' => $ovEnd,
            'harga' => 1500000,
            'min_malam' => 2,
        ]);

        $this->postJson('/api/quote', [
            'villa_slug' => $villa->slug,
            'checkin_date' => $ovStart,
            'checkout_date' => now('Asia/Jakarta')->addDays(41)->toDateString(),
            'jumlah_tamu' => 2,
        ])->assertStatus(422)->assertJsonPath('min_malam', 2);
    }

    public function test_draft_api_creates_draft_deduplicates_within_15_minutes_and_blocks_honeypot(): void
    {
        Queue::fake();

        $villa = Villa::query()->where('slug', 'villa-edelweiss-dieng')->firstOrFail();
        $in = now('Asia/Jakarta')->addDays(15)->toDateString();
        $out = now('Asia/Jakarta')->addDays(17)->toDateString();

        // Bot yang mengisi honeypot ditolak
        $this->postJson('/api/drafts', [
            'villa_slug' => $villa->slug,
            'checkin_date' => $in,
            'checkout_date' => $out,
            'jumlah_tamu' => 2,
            'nama' => 'Bot Spam',
            'wa_number' => '081234567890',
            'website_url' => 'https://spam.example.com',
        ])->assertStatus(422);

        // Request valid pertama -> buat draft baru + antrekan Telegram
        $first = $this->postJson('/api/drafts', [
            'villa_slug' => $villa->slug,
            'checkin_date' => $in,
            'checkout_date' => $out,
            'jumlah_tamu' => 4,
            'nama' => 'Budi Santoso',
            'wa_number' => '0812-3456-7890',
            'catatan' => 'Minta extra bed 1',
        ]);

        $first->assertStatus(201)->assertJsonPath('is_new', true);
        $token = $first->json('draft_token');
        $this->assertStringStartsWith('https://wa.me/6289680551957?text=', $first->json('wa_url'));
        $this->assertStringContainsString($token, $first->json('wa_url'));
        Queue::assertPushed(SendTelegramNewDraftJob::class, 1);

        // Klik ulang dalam 15 menit (nomor format +62) -> reuse draft sama & tidak kirim Telegram ulang
        $second = $this->postJson('/api/drafts', [
            'villa_slug' => $villa->slug,
            'checkin_date' => $in,
            'checkout_date' => $out,
            'jumlah_tamu' => 5,
            'nama' => 'Budi Santoso',
            'wa_number' => '+6281234567890',
            'catatan' => 'Minta extra bed 2',
        ]);

        $second->assertStatus(200)
            ->assertJsonPath('is_new', false)
            ->assertJsonPath('draft_token', $token);
        Queue::assertPushed(SendTelegramNewDraftJob::class, 1);
        $this->assertSame(1, Booking::query()->where('draft_token', $token)->count());
        $this->assertDatabaseHas('bookings', [
            'draft_token' => $token,
            'guest_wa_draft' => '6281234567890',
            'jumlah_tamu' => 5,
        ]);
    }
}
