<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\User;
use App\Models\Villa;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FullCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalMetricsAndLogsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_manual_booking_conflict_does_not_leave_orphan_booking(): void
    {
        $owner = User::query()->where('role', UserRole::Owner)->firstOrFail();
        $villa = Villa::query()->firstOrFail();

        $checkin = now('Asia/Jakarta')->addDays(15)->toDateString();
        $checkout = now('Asia/Jakarta')->addDays(17)->toDateString();

        // Booking pertama sukses & kunci tanggal
        $this->actingAs($owner)->post('/admin/bookings', [
            'villa_id' => $villa->id,
            'checkin_date' => $checkin,
            'checkout_date' => $checkout,
            'jumlah_tamu' => 4,
            'nama' => 'Tamu Pertama',
            'wa_number' => '081234567001',
            'sumber' => 'manual',
            'confirm_dp' => '1',
            'issue_code' => '1',
        ])->assertRedirect();

        $this->assertDatabaseCount('bookings', 1);

        // Booking kedua pada tanggal bentrok harus ditolak dan TIDAK meninggalkan record yatim
        $this->actingAs($owner)->post('/admin/bookings', [
            'villa_id' => $villa->id,
            'checkin_date' => $checkin,
            'checkout_date' => $checkout,
            'jumlah_tamu' => 2,
            'nama' => 'Tamu Bentrok',
            'wa_number' => '081234567002',
            'sumber' => 'manual',
            'confirm_dp' => '1',
            'issue_code' => '1',
        ])->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_dashboard_metrics_and_formatted_activity_logs_render_cleanly(): void
    {
        $owner = User::query()->where('role', UserRole::Owner)->firstOrFail();
        $villa = Villa::query()->firstOrFail();

        $this->actingAs($owner)->post('/admin/amenities', [
            'nama' => 'Jacuzzi Uji',
            'ikon' => 'sparkles',
            'urutan' => 20,
        ])->assertRedirect();

        $this->actingAs($owner)->post('/admin/bookings', [
            'villa_id' => $villa->id,
            'checkin_date' => now('Asia/Jakarta')->addDays(3)->toDateString(),
            'checkout_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
            'jumlah_tamu' => 4,
            'nama' => 'Tamu Operasional',
            'wa_number' => '081234567099',
            'sumber' => 'wa',
            'confirm_dp' => '1',
            'issue_code' => '1',
        ])->assertRedirect();

        $booking = Booking::query()->latest('id')->firstOrFail();

        // Trigger FU Client WA -> harus masuk log Follow-Up WA
        $this->actingAs($owner)
            ->getJson("/admin/bookings/{$booking->id}/wa-template/b4")
            ->assertOk()
            ->assertJsonPath('code', 'b4');

        // Dashboard operasional menampilkan seluruh panel baru
        $this->actingAs($owner)->get('/admin')
            ->assertOk()
            ->assertSee('Ringkasan Operasional')
            ->assertSee('Inventori Villa')
            ->assertSee('Performa &amp; Kontribusi per Villa', false)
            ->assertSee('Aktivitas Terbaru')
            ->assertSee('Dana Sewa Diterima');

        // Halaman log terstruktur menampilkan judul manusiawi & filter kategori
        $this->actingAs($owner)->get('/admin/activity-logs?kategori=followup')
            ->assertOk()
            ->assertSee('Follow-Up Client via WhatsApp')
            ->assertSee('Tamu Operasional');

        $this->actingAs($owner)->get('/admin/activity-logs?kategori=amenity')
            ->assertOk()
            ->assertSee('Tambah Fasilitas Villa')
            ->assertSee('Jacuzzi Uji');
    }

    public function test_full_catalog_seeder_is_idempotent_and_installs_13_villas_and_photos(): void
    {
        Storage::fake('public');

        $this->seed(FullCatalogSeeder::class);
        $this->seed(FullCatalogSeeder::class);

        $this->assertSame(15, Amenity::query()->count());
        $this->assertSame(13, Villa::query()->count());
        $this->assertSame(26, \App\Models\VillaPhoto::query()->count());

        $pavilion = Villa::query()->where('kode_prefix', 'DPL')->firstOrFail();
        $this->assertCount(2, $pavilion->photos);
        Storage::disk('public')->assertExists($pavilion->photos->first()->path);
    }

    public function test_admin_calendar_multi_day_block_and_price_override_apply_to_full_range(): void
    {
        $owner = User::query()->where('role', UserRole::Owner)->firstOrFail();
        $this->seed(FullCatalogSeeder::class);
        $villa = Villa::query()->where('kode_prefix', 'SVN')->firstOrFail();

        $month = now('Asia/Jakarta')->addMonth()->format('Y-m');
        $blockStart = "{$month}-10";
        $blockEnd = "{$month}-15";
        $ovStart = "{$month}-20";
        $ovEnd = "{$month}-23";

        // 1. Simpan blok rentang 10–15 (6 hari penuh)
        $this->actingAs($owner)->post("/admin/villas/{$villa->id}/blocks", [
            'tanggal_mulai' => $blockStart,
            'tanggal_selesai' => $blockEnd,
            'alasan' => 'perawatan',
            'catatan' => 'Perawatan cat kayu',
        ])->assertRedirect();

        // 2. Simpan override harga rentang 20–23 (4 malam penuh)
        $this->actingAs($owner)->post("/admin/villas/{$villa->id}/overrides", [
            'tanggal_mulai' => $ovStart,
            'tanggal_selesai' => $ovEnd,
            'harga' => 1950000,
            'min_malam' => 2,
            'catatan' => 'Tarif Spesial Uji',
        ])->assertRedirect();

        // 3. Verifikasi halaman kalender admin merender seluruh tanggal terblokir (10..15) dan override (20..23)
        $this->actingAs($owner)
            ->get("/admin/kalender?villa_id={$villa->id}&month={$month}")
            ->assertOk()
            ->assertSee('6 hari')
            ->assertSee('4 malam')
            ->assertSee('Tarif Spesial Uji')
            ->assertSee('★ 1.950rb');

        // 4. Verifikasi API kalender publik & quote memakai blok 10..15 & tarif override 20..23
        $calResp = $this->getJson("/api/villas/{$villa->slug}/calendar?from={$month}&months=1")
            ->assertOk();

        $days = collect($calResp->json('months.0.days'))->keyBy('date');
        foreach (range(10, 15) as $d) {
            $dt = sprintf('%s-%02d', $month, $d);
            $this->assertFalse($days[$dt]['is_available'], "Tanggal {$dt} harus terblokir");
            $this->assertSame('blocked', $days[$dt]['reason']);
        }
        foreach (range(20, 23) as $d) {
            $dt = sprintf('%s-%02d', $month, $d);
            $this->assertSame(1950000, $days[$dt]['price'], "Harga override pada {$dt} harus 1.950.000");
        }

        $quote = $this->postJson('/api/quote', [
            'villa_slug' => $villa->slug,
            'checkin_date' => "{$month}-20",
            'checkout_date' => "{$month}-22",
        ])->assertOk();
        $this->assertSame(3900000, $quote->json('subtotal'));
    }
}
