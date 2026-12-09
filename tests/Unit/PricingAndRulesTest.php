<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentStatus;
use App\Enums\VillaStatus;
use App\Models\Booking;
use App\Models\PriceOverride;
use App\Models\Setting;
use App\Models\Villa;
use App\Services\PricingService;
use App\Services\WhatsAppTemplateService;
use App\Support\PhoneNormalizer;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PricingAndRulesTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    private WhatsAppTemplateService $wa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricing = app(PricingService::class);
        $this->wa = app(WhatsAppTemplateService::class);

        Setting::setValue('biaya_admin_default', '25000');
        Setting::setValue('dp_mode', 'persen');
        Setting::setValue('dp_value', '30');
        Setting::setValue('batas_pelunasan_hari', '7');
        Setting::setValue('batas_reschedule_hari', '7');
        Setting::setValue('batas_batal_hari', '7');
    }

    public function test_pricing_six_scenarios_weekday_weekend_mixed_cross_month_override_and_dp(): void
    {
        $villa = Villa::query()->create([
            'nama' => 'Villa Dieng Test',
            'slug' => 'villa-dieng-test',
            'harga_weekday' => 900000,
            'harga_weekend' => 1300000,
            'hari_weekend' => [5, 6], // Jumat & Sabtu
            'min_malam' => 1,
            'status' => VillaStatus::Aktif,
        ]);

        // Override musim ramai lintas bulan: 30 Des 2026 - 02 Jan 2027, min 2 malam
        PriceOverride::query()->create([
            'villa_id' => $villa->id,
            'tanggal_mulai' => '2026-12-30',
            'tanggal_selesai' => '2027-01-02',
            'harga' => 1900000,
            'min_malam' => 2,
            'catatan' => 'Tahun Baru',
        ]);

        // 1. Weekday murni (Senin-Rabu 14-16 Des 2026 = 2 x 900rb + 25rb = 1.825.000)
        $q1 = $this->pricing->calculateQuote($villa, Carbon::parse('2026-12-14', 'Asia/Jakarta'), Carbon::parse('2026-12-16', 'Asia/Jakarta'));
        $this->assertSame(2, $q1['malam']);
        $this->assertSame(1800000, $q1['subtotal']);
        $this->assertSame(1825000, $q1['total']);
        $this->assertSame((int) round(1825000 * 0.30, 0, PHP_ROUND_HALF_UP), $q1['dp_nominal']);

        // 2. Weekend murni (Jumat-Minggu 11-13 Des 2026 = 2 x 1.3jt + 25rb = 2.625.000)
        $q2 = $this->pricing->calculateQuote($villa, Carbon::parse('2026-12-11', 'Asia/Jakarta'), Carbon::parse('2026-12-13', 'Asia/Jakarta'));
        $this->assertSame(2600000, $q2['subtotal']);
        $this->assertSame(2625000, $q2['total']);

        // 3. Campuran (Kamis-Sabtu 10-12 Des 2026 = Kam 900rb + Jum 1.3jt = 2.2jt)
        $q3 = $this->pricing->calculateQuote($villa, Carbon::parse('2026-12-10', 'Asia/Jakarta'), Carbon::parse('2026-12-12', 'Asia/Jakarta'));
        $this->assertSame(2200000, $q3['subtotal']);

        // 4. Lintas bulan + Override musim ramai (31 Des 2026 - 3 Jan 2027: 31 Des 1.9jt + 1 Jan 1.9jt + 2 Jan 1.9jt = 5.7jt)
        $q4 = $this->pricing->calculateQuote($villa, Carbon::parse('2026-12-31', 'Asia/Jakarta'), Carbon::parse('2027-01-03', 'Asia/Jakarta'));
        $this->assertSame(3, $q4['malam']);
        $this->assertSame(2, $q4['min_malam']);
        $this->assertSame(5700000, $q4['subtotal']);

        // 5. Override berakhir lalu kembali ke tarif normal (2 Jan 1.9jt + 3 Jan Minggu 900rb = 2.8jt)
        $q5 = $this->pricing->calculateQuote($villa, Carbon::parse('2027-01-02', 'Asia/Jakarta'), Carbon::parse('2027-01-04', 'Asia/Jakarta'));
        $this->assertSame(2800000, $q5['subtotal']);

        // 6. Mode DP nominal tetap
        Setting::setValue('dp_mode', 'nominal');
        Setting::setValue('dp_value', '500000');
        $q6 = $this->pricing->calculateQuote($villa, Carbon::parse('2026-12-14', 'Asia/Jakarta'), Carbon::parse('2026-12-16', 'Asia/Jakarta'));
        $this->assertSame(500000, $q6['dp_nominal']);
        $this->assertSame(1325000, $q6['sisa_pelunasan']);
    }

    public function test_phone_normalizer_handles_indonesian_formats(): void
    {
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('+62 812 3456 7890'));
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('6281234567890'));
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('81234567890'));

        $this->expectException(InvalidArgumentException::class);
        PhoneNormalizer::normalize('123');
    }

    public function test_h7_inclusive_boundary_and_refund_rules_and_last_minute_deadline(): void
    {
        $today = $this->pricing->todayWib();

        $exactH7 = $today->copy()->addDays(7);
        $h6 = $today->copy()->addDays(6);
        $h2 = $today->copy()->addDays(2);

        $this->assertTrue($this->pricing->canReschedule($exactH7));
        $this->assertFalse($this->pricing->canReschedule($h6));

        // H-7 refund: paid - admin; pengaman max(0, ...) bila paid < admin
        $this->assertSame(475000, $this->pricing->calculateCancelRefund($exactH7, 500000, 25000, false));
        $this->assertSame(0, $this->pricing->calculateCancelRefund($exactH7, 10000, 25000, false));
        // H-6 hangus
        $this->assertSame(0, $this->pricing->calculateCancelRefund($h6, 500000, 25000, false));
        // Batal oleh pengelola = 100% tanpa potongan admin bahkan jika H-6
        $this->assertSame(500000, $this->pricing->calculateCancelRefund($h6, 500000, 25000, true));

        // Last-minute booking (H-2): batas pelunasan tidak mundur ke masa lalu (< hari ini)
        $this->assertSame($today->toDateString(), $this->pricing->computePaymentDeadline($h2)->toDateString());
    }

    public function test_whatsapp_templates_clean_optional_lines_and_include_draft_id(): void
    {
        Setting::setValue('wa_template_guest', "Halo\nID Draft: {draft_id}\nVilla: {villa}\n{catatan}\n{catatan_kapasitas}\nTerima kasih");
        Setting::setValue('wa_template_b1', "Halo {nama}\n- Subtotal: Rp {subtotal}\n- Biaya tambahan: Rp {biaya_tambahan}\n- Total: Rp {total}");

        $villa = Villa::query()->create([
            'nama' => 'Villa Edelweiss',
            'slug' => 'villa-edelweiss',
            'kapasitas_tamu' => 6,
            'harga_weekday' => 900000,
            'harga_weekend' => 1300000,
            'hari_weekend' => [5, 6],
            'status' => VillaStatus::Aktif,
        ]);

        $booking = new Booking([
            'draft_token' => 'DRF-9K8M2P',
            'villa_id' => $villa->id,
            'guest_name_draft' => 'Sari',
            'guest_wa_draft' => '6281299998888',
            'checkin_date' => '2026-12-20',
            'checkout_date' => '2026-12-22',
            'malam' => 2,
            'jumlah_tamu' => 8,
            'status' => BookingStatus::Draft,
            'status_pembayaran' => PaymentStatus::Belum,
            'harga_sewa_snapshot' => 1800000,
            'biaya_tambahan' => 0,
            'biaya_admin' => 25000,
            'total' => 1825000,
            'dp_nominal' => 547500,
            'deposit_status' => DepositStatus::TidakAda,
            'catatan_tamu' => null,
        ]);
        $booking->setRelation('villa', $villa);

        $msgGuest = $this->wa->renderGuestDraftMessage($booking);
        $this->assertStringContainsString('ID Draft: DRF-9K8M2P', $msgGuest);
        $this->assertStringContainsString('melebihi kapasitas standar (6 orang)', $msgGuest);
        $this->assertStringNotContainsString('Catatan Tamu:', $msgGuest);

        $msgB1 = $this->wa->renderAdminTemplate($booking, 'b1');
        $this->assertStringNotContainsString('Biaya tambahan: Rp 0', $msgB1);
        $this->assertStringContainsString('Total: Rp 1.825.000', $msgB1);
    }
}
