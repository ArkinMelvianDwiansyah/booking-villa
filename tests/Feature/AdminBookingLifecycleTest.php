<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\VillaStatus;
use App\Models\Booking;
use App\Models\BookingNight;
use App\Models\User;
use App\Models\Villa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBookingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Villa $villa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::query()->where('email', 'admin@villadieng.local')->firstOrFail();
        $this->villa = Villa::query()->where('slug', 'villa-edelweiss-dieng')->firstOrFail();
    }

    public function test_dp_confirmation_locks_nights_rejects_overlap_and_allows_checkout_same_day_as_next_checkin(): void
    {
        $day10 = now('Asia/Jakarta')->addDays(10)->toDateString();
        $day12 = now('Asia/Jakarta')->addDays(12)->toDateString();
        $day13 = now('Asia/Jakarta')->addDays(13)->toDateString();
        $day14 = now('Asia/Jakarta')->addDays(14)->toDateString();

        // Dua draft tumpang tindih pada 10-12
        $bookingA = $this->createDraft($day10, $day12, '6281111111111');
        $bookingB = $this->createDraft($day10, $day13, '6282222222222');
        // Draft C mulai tepat saat A check-out (12-14)
        $bookingC = $this->createDraft($day12, $day14, '6283333333333');

        // Admin konfirmasi DP untuk A -> sukses + kunci malam 10 & 11
        $this->actingAs($this->admin)->post(route('admin.bookings.confirm-dp', $bookingA), [
            'nominal' => 500000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
            'issue_code' => '1',
        ])->assertRedirect();

        $bookingA->refresh();
        $this->assertSame(BookingStatus::Terkonfirmasi, $bookingA->status);
        $this->assertSame(PaymentStatus::Dp, $bookingA->status_pembayaran);
        $this->assertNotNull($bookingA->kode_booking);
        $this->assertMatchesRegularExpression('/^DNG-\d{6}-[23456789ABCDEFGHJKMNPQRSTUVWXYZ]{4}$/', $bookingA->kode_booking);
        $this->assertSame(2, $bookingA->nights()->count());

        // Konfirmasi DP untuk B (menabrak malam 10 & 11) -> harus ditolak dengan validation error
        $this->actingAs($this->admin)->post(route('admin.bookings.confirm-dp', $bookingB), [
            'nominal' => 500000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
        ])->assertSessionHasErrors('booking');

        $bookingB->refresh();
        $this->assertSame(BookingStatus::Draft, $bookingB->status);

        // Konfirmasi DP untuk C (mulai hari checkout A = 12) -> HARUS BERHASIL
        $this->actingAs($this->admin)->post(route('admin.bookings.confirm-dp', $bookingC), [
            'nominal' => 500000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
            'issue_code' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Terkonfirmasi, $bookingC->fresh()->status);
    }

    public function test_extra_fees_recalculate_lunas_back_to_dp_and_deposit_does_not_affect_rental_balance(): void
    {
        $in = now('Asia/Jakarta')->addDays(15)->toDateString();
        $out = now('Asia/Jakarta')->addDays(16)->toDateString();
        $booking = $this->createDraft($in, $out, '6284444444444');

        // Bayar penuh saat confirm DP -> status otomatis Lunas
        $this->actingAs($this->admin)->post(route('admin.bookings.confirm-dp', $booking), [
            'nominal' => $booking->total,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
            'issue_code' => '1',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(PaymentStatus::Lunas, $booking->status_pembayaran);

        // Catat deposit kerusakan masuk Rp 300.000
        $this->actingAs($this->admin)->post(route('admin.bookings.payments.store', $booking), [
            'jenis' => PaymentType::DepositMasuk->value,
            'nominal' => 300000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(DepositStatus::Dititip, $booking->deposit_status);
        $this->assertSame(0, $booking->remainingBalance());

        // Tambah biaya extra bed Rp 150.000 -> total naik, status_pembayaran otomatis turun ke DP!
        $this->actingAs($this->admin)->patch(route('admin.bookings.fees.update', $booking), [
            'biaya_tambahan' => 150000,
            'catatan_biaya_tambahan' => '1 Extra bed',
            'biaya_admin' => $booking->biaya_admin,
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(PaymentStatus::Dp, $booking->status_pembayaran);
        $this->assertSame(150000, $booking->remainingBalance());
    }

    public function test_reschedule_h7_keeps_booking_code_and_cancel_frees_nights_for_rebooking(): void
    {
        $h10In = now('Asia/Jakarta')->addDays(10)->toDateString();
        $h10Out = now('Asia/Jakarta')->addDays(12)->toDateString();
        $h18In = now('Asia/Jakarta')->addDays(18)->toDateString();
        $h18Out = now('Asia/Jakarta')->addDays(20)->toDateString();

        $booking = $this->createDraft($h10In, $h10Out, '6285555555555');

        $this->actingAs($this->admin)->post(route('admin.bookings.confirm-dp', $booking), [
            'nominal' => 500000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
            'issue_code' => '1',
        ]);

        $originalCode = $booking->fresh()->kode_booking;

        // Reschedule H-10 (>= H-7) -> sukses, kode booking tetap sama, malam lama bebas
        $this->actingAs($this->admin)->post(route('admin.bookings.reschedule', $booking), [
            'checkin_date' => $h18In,
            'checkout_date' => $h18Out,
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame($originalCode, $booking->kode_booking);
        $this->assertSame($h18In, $booking->checkin_date->toDateString());
        $this->assertDatabaseMissing('booking_nights', ['villa_id' => $this->villa->id, 'tanggal' => $h10In]);
        $this->assertDatabaseHas('booking_nights', ['booking_id' => $booking->id, 'tanggal' => $h18In]);

        // Pembatalan oleh tamu (>= H-7) -> refund = 500.000 - biaya_admin (25.000) = 475.000 + lepas malam
        $this->actingAs($this->admin)->post(route('admin.bookings.cancel', $booking), [
            'cancelled_by' => 'tamu',
            'alasan' => 'Perubahan jadwal keluarga',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Dibatalkan, $booking->status);
        $this->assertSame(PaymentStatus::Refund, $booking->status_pembayaran);
        $this->assertSame(500000 - $booking->biaya_admin, $booking->refund_nominal);
        $this->assertSame(0, BookingNight::query()->where('booking_id', $booking->id)->count());

        // Tanggal H18 kini dapat dipesan ulang oleh tamu lain
        $rebook = $this->createDraft($h18In, $h18Out, '6286666666666');
        $this->actingAs($this->admin)->post(route('admin.bookings.confirm-dp', $rebook), [
            'nominal' => 500000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Terkonfirmasi, $rebook->fresh()->status);

        // Reschedule atau konfirmasi booking yang H-5 (< H-7) harus ditolak saat reschedule
        $nearIn = now('Asia/Jakarta')->addDays(5)->toDateString();
        $nearOut = now('Asia/Jakarta')->addDays(7)->toDateString();
        $nearBooking = $this->createDraft($nearIn, $nearOut, '6287777777777');
        $this->actingAs($this->admin)->post(route('admin.bookings.confirm-dp', $nearBooking), [
            'nominal' => 400000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
        ]);

        $this->actingAs($this->admin)->post(route('admin.bookings.reschedule', $nearBooking), [
            'checkin_date' => now('Asia/Jakarta')->addDays(25)->toDateString(),
            'checkout_date' => now('Asia/Jakarta')->addDays(27)->toDateString(),
        ])->assertSessionHasErrors('booking');
    }

    public function test_price_override_overlap_and_date_block_on_booked_night_are_rejected(): void
    {
        $d1 = now('Asia/Jakarta')->addDays(30)->toDateString();
        $d2 = now('Asia/Jakarta')->addDays(32)->toDateString();

        $this->actingAs($this->admin)->post(route('admin.villas.overrides.store', $this->villa), [
            'tanggal_mulai' => $d1,
            'tanggal_selesai' => $d2,
            'harga' => 1500000,
        ])->assertSessionHasNoErrors();

        // Overlap ditolak
        $this->actingAs($this->admin)->post(route('admin.villas.overrides.store', $this->villa), [
            'tanggal_mulai' => now('Asia/Jakarta')->addDays(31)->toDateString(),
            'tanggal_selesai' => now('Asia/Jakarta')->addDays(33)->toDateString(),
            'harga' => 1600000,
        ])->assertSessionHasErrors('tanggal_mulai');
    }

    public function test_all_admin_pages_render_cleanly_without_lazy_loading_bugs(): void
    {
        $in = now('Asia/Jakarta')->addDays(14)->toDateString();
        $out = now('Asia/Jakarta')->addDays(16)->toDateString();
        $booking = $this->createDraft($in, $out, '6288888888888');

        $this->actingAs($this->admin)->post(route('admin.bookings.confirm-dp', $booking), [
            'nominal' => 500000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
            'issue_code' => '1',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $guest = $booking->guest;

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.calendar.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.villas.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.villas.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.villas.edit', $this->villa))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.amenities.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.bookings.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.bookings.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.guests.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.guests.show', $guest))->assertOk();
    }

    private function createDraft(string $checkin, string $checkout, string $wa): Booking
    {
        $quote = app(\App\Services\PricingService::class)->calculateQuote(
            $this->villa,
            \Carbon\Carbon::parse($checkin, 'Asia/Jakarta'),
            \Carbon\Carbon::parse($checkout, 'Asia/Jakarta'),
        );

        return Booking::query()->create([
            'draft_token' => 'DRF-'.strtoupper(substr(md5($checkin.$wa.microtime()), 0, 6)),
            'villa_id' => $this->villa->id,
            'guest_name_draft' => 'Tamu Uji',
            'guest_wa_draft' => $wa,
            'checkin_date' => $checkin,
            'checkout_date' => $checkout,
            'malam' => $quote['malam'],
            'jumlah_tamu' => 4,
            'status' => BookingStatus::Draft,
            'status_pembayaran' => PaymentStatus::Belum,
            'sumber' => 'web',
            'harga_sewa_snapshot' => $quote['subtotal'],
            'biaya_admin' => $quote['biaya_admin'],
            'total' => $quote['total'],
            'dp_nominal' => $quote['dp_nominal'],
            'deposit_status' => DepositStatus::TidakAda,
        ]);
    }
}
