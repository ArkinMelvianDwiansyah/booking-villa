<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Enums\VillaStatus;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\DateBlock;
use App\Models\Guest;
use App\Models\GuestDocument;
use App\Models\Payment;
use App\Models\PriceOverride;
use App\Models\Setting;
use App\Models\User;
use App\Models\Villa;
use App\Models\VillaPhoto;
use App\Models\VillaReview;
use App\Services\BookingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class FullEndToEndQaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_complete_customer_to_admin_lifecycle_including_1_night_and_consecutive_checkout_checkin(): void
    {
        Queue::fake();

        $owner = User::query()->where('email', 'owner@villadieng.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@villadieng.local')->firstOrFail();
        $villa = Villa::query()->where('slug', 'villa-edelweiss-dieng')->firstOrFail();

        // Pastikan menginap 1 malam (H+10 -> H+11) & tamu berikutnya check-in di H+11 (14.00) saat tamu 1 check-out (12.00)
        $day10 = now('Asia/Jakarta')->addDays(10)->toDateString();
        $day11 = now('Asia/Jakarta')->addDays(11)->toDateString();
        $day12 = now('Asia/Jakarta')->addDays(12)->toDateString();

        // 1. CUSTOMER JOURNEY: Beranda -> Katalog -> Detail -> Calendar API -> Quote API -> Submit Draft
        $this->get('/')->assertOk()->assertSee('14.00 WIB')->assertSee('12.00 WIB');
        $this->get("/villa?checkin={$day10}&checkout={$day11}&tamu=4")->assertOk()->assertSee($villa->nama);
        $this->get("/villa/{$villa->slug}")->assertOk()->assertSeeText('Check-in (14.00 WIB)')->assertSeeText('Check-out (12.00 WIB)');

        $monthParam = substr($day10, 0, 7).'-01';
        $this->getJson("/api/villas/{$villa->slug}/calendar?from={$monthParam}&months=2")
            ->assertOk()
            ->assertJsonStructure(['villa_id', 'months']);

        $quoteResp = $this->postJson('/api/quote', [
            'villa_slug' => $villa->slug,
            'checkin_date' => $day10,
            'checkout_date' => $day11,
            'jumlah_tamu' => 4,
        ])->assertOk()->assertJsonPath('malam', 1);

        $draftResp1 = $this->postJson('/api/drafts', [
            'villa_slug' => $villa->slug,
            'checkin_date' => $day10,
            'checkout_date' => $day11,
            'jumlah_tamu' => 4,
            'nama' => 'Asad Tamu 1',
            'wa_number' => '08968051957',
            'catatan' => 'Butuh air hangat siap',
        ])->assertStatus(201);

        $waUrl1 = (string) $draftResp1->json('wa_url');
        $this->assertStringStartsWith('https://wa.me/6289680551957?text=', $waUrl1);
        $decodedWa1 = rawurldecode(explode('?text=', $waUrl1, 2)[1]);
        $this->assertStringContainsString('mulai 14.00 WIB', $decodedWa1);
        $this->assertStringContainsString('maks. 12.00 WIB · 1 malam', $decodedWa1);

        // Customer 2 membuat draft untuk tanggal check-out Customer 1 (H+11 -> H+12)
        $draftResp2 = $this->postJson('/api/drafts', [
            'villa_slug' => $villa->slug,
            'checkin_date' => $day11,
            'checkout_date' => $day12,
            'jumlah_tamu' => 3,
            'nama' => 'Budi Tamu 2',
            'wa_number' => '081277776666',
        ])->assertStatus(201);

        $booking1 = Booking::query()->where('draft_token', $draftResp1->json('draft_token'))->firstOrFail();
        $booking2 = Booking::query()->where('draft_token', $draftResp2->json('draft_token'))->firstOrFail();

        // 2. ADMIN LOGIN & RINGKASAN
        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($booking1->draft_token)
            ->assertSee('Perlu Tindakan');

        // 3. ADMIN SET MENUNGGU PEMBAYARAN + CEK TEMPLATE B1
        $this->actingAs($admin)->post(route('admin.bookings.waiting', $booking1), [
            'dp_nominal' => $booking1->dp_nominal,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->getJson(route('admin.bookings.wa-template', [$booking1, 'b1']))
            ->assertOk()
            ->assertJsonFragment(['code' => 'b1']);

        // 4. ADMIN CATAT DP + UPLOAD BUKTI TRANSFER + TERBITKAN KODE BOOKING
        $proofFile = UploadedFile::fake()->image('bukti-dp.jpg', 600, 800);
        $this->actingAs($admin)->post(route('admin.bookings.confirm-dp', $booking1), [
            'nominal' => $booking1->dp_nominal,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
            'rekening_tujuan' => 'BCA 1234567890',
            'bukti' => $proofFile,
            'issue_code' => '1',
        ])->assertSessionHasNoErrors();

        $booking1->refresh();
        $this->assertSame(BookingStatus::Terkonfirmasi, $booking1->status);
        $this->assertNotNull($booking1->kode_booking);

        // Cek bukti transfer terenkripsi dapat dibuka lewat signed URL
        $paymentDp = Payment::query()->where('booking_id', $booking1->id)->where('jenis', PaymentType::Dp)->firstOrFail();
        Storage::disk('local')->assertExists($paymentDp->bukti_path);
        $signedProofUrl = URL::temporarySignedRoute('admin.payments.proof', now()->addMinutes(5), ['payment' => $paymentDp->id]);
        $this->actingAs($admin)->get($signedProofUrl)->assertOk();

        // 5. CEK KALENDER PUBLIK & ADMIN: H+10 terkunci, H+11 (hari CO jam 12) TETAP TERSEDIA untuk check-in jam 14!
        $calData = $this->getJson("/api/villas/{$villa->slug}/calendar?from={$monthParam}&months=2")->json('months');
        $allDays = collect($calData)->flatMap(fn ($m) => $m['days'])->keyBy('date');
        $this->assertFalse($allDays[$day10]['is_available']);
        $this->assertSame('booked', $allDays[$day10]['reason']);
        $this->assertTrue($allDays[$day11]['is_available']);

        $this->actingAs($admin)->get(route('admin.calendar.index', ['villa_id' => $villa->id, 'month' => substr($day10, 0, 7)]))
            ->assertOk()
            ->assertSee('Asad Tamu 1');

        // 6. KONFIRMASI BOOKING 2 (check-in H+11 jam 14.00, tepat saat Booking 1 check-out jam 12.00) -> SUKSES
        $this->actingAs($admin)->post(route('admin.bookings.confirm-dp', $booking2), [
            'nominal' => $booking2->dp_nominal,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
            'issue_code' => '1',
        ])->assertSessionHasNoErrors();

        // 7. BIAYA TAMBAHAN + PELUNASAN + DEPOSIT KERUSAKAN + OMZET TIDAK TERCAMPUR DEPOSIT
        $this->actingAs($admin)->patch(route('admin.bookings.fees.update', $booking1), [
            'biaya_tambahan' => 100000,
            'catatan_biaya_tambahan' => 'Extra bed 1',
            'biaya_admin' => $booking1->biaya_admin,
        ])->assertSessionHasNoErrors();

        $booking1->refresh();
        $remaining = $booking1->remainingBalance();
        $this->assertGreaterThan(0, $remaining);

        $this->actingAs($admin)->post(route('admin.bookings.payments.store', $booking1), [
            'jenis' => PaymentType::Pelunasan->value,
            'nominal' => $remaining,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
            'rekening_tujuan' => 'BCA',
        ])->assertSessionHasNoErrors();

        $booking1->refresh();
        $this->assertSame(PaymentStatus::Lunas, $booking1->status_pembayaran);
        $this->assertSame(0, $booking1->remainingBalance());

        // Deposit masuk 300rb -> status Dititip, omzet tetap hanya total sewa (tanpa 300rb)
        $this->actingAs($admin)->post(route('admin.bookings.payments.store', $booking1), [
            'jenis' => PaymentType::DepositMasuk->value,
            'nominal' => 300000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(DepositStatus::Dititip, $booking1->fresh()->deposit_status);

        // 8. UPLOAD KTP + CHECK-IN + SELESAI + DEPOSIT KEMBALI
        $this->actingAs($admin)->post(route('admin.documents.store'), [
            'booking_id' => $booking1->id,
            'guest_id' => $booking1->guest_id,
            'jenis' => 'ktp',
            'file' => UploadedFile::fake()->image('ktp-asad.jpg', 900, 600),
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('admin.bookings.checkin', $booking1))->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::CheckIn, $booking1->fresh()->status);

        $this->actingAs($admin)->post(route('admin.bookings.complete', $booking1))->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Selesai, $booking1->fresh()->status);

        $this->actingAs($admin)->post(route('admin.bookings.payments.store', $booking1), [
            'jenis' => PaymentType::DepositKembali->value,
            'nominal' => 300000,
            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(DepositStatus::Dikembalikan, $booking1->fresh()->deposit_status);

        // Status terminal Selesai menolak transisi lanjut
        $this->actingAs($admin)->post(route('admin.bookings.cancel', $booking1), [
            'cancelled_by' => 'tamu',
            'alasan' => 'Test terminal',
        ])->assertSessionHasErrors('booking');

        // Catatan internal & detail booking render mulus
        $this->actingAs($admin)->patch(route('admin.bookings.note.update', $booking1), [
            'catatan_internal' => 'Tamu sangat kooperatif dan unit bersih.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->get(route('admin.bookings.show', $booking1))
            ->assertOk()
            ->assertSee($booking1->kode_booking)
            ->assertSee('Tamu sangat kooperatif');
    }

    public function test_admin_crud_villas_photos_reviews_blocks_amenities_guests_and_owner_settings(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $owner = User::query()->where('email', 'owner@villadieng.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@villadieng.local')->firstOrFail();

        // 1. Booking Manual langsung kunci tanggal
        $v = Villa::query()->firstOrFail();
        $manIn = now('Asia/Jakarta')->addDays(20)->toDateString();
        $manOut = now('Asia/Jakarta')->addDays(22)->toDateString();

        $this->actingAs($admin)->post(route('admin.bookings.store'), [
            'villa_id' => $v->id,
            'checkin_date' => $manIn,
            'checkout_date' => $manOut,
            'jumlah_tamu' => 4,
            'nama' => 'Pelanggan Telepon',
            'wa_number' => '081355554444',
            'sumber' => 'manual',
            'confirm_dp' => '1',
            'dp_paid_nominal' => 600000,
            'issue_code' => '1',
        ])->assertSessionHasNoErrors();

        $manualBooking = Booking::query()->where('guest_wa_draft', '6281355554444')->firstOrFail();
        $this->assertSame(BookingStatus::Terkonfirmasi, $manualBooking->status);

        // 2. Blok Tanggal: ditolak jika menabrak malam terkunci, berhasil jika tanggal kosong, lalu lepas blok
        $this->actingAs($admin)->post(route('admin.villas.blocks.store', $v), [
            'tanggal_mulai' => $manIn,
            'tanggal_selesai' => $manIn,
            'alasan' => 'perawatan',
        ])->assertSessionHasErrors('tanggal_mulai');

        $freeBlock = now('Asia/Jakarta')->addDays(35)->toDateString();
        $this->actingAs($admin)->post(route('admin.villas.blocks.store', $v), [
            'tanggal_mulai' => $freeBlock,
            'tanggal_selesai' => $freeBlock,
            'alasan' => 'pemilik',
            'catatan' => 'Dipakai keluarga',
        ])->assertSessionHasNoErrors();

        $block = DateBlock::query()->where('villa_id', $v->id)->whereDate('tanggal_mulai', $freeBlock)->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.villas.blocks.destroy', [$v, $block]))->assertSessionHasNoErrors();

        // 3. Create & Update Villa + Upload Foto WebP + Set Cover + Reorder + Delete Foto + Reviews
        $amenity = Amenity::query()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.villas.store'), [
            'nama' => 'Villa Dieng QA Baru',
            'slug' => 'villa-dieng-qa-baru',
            'deskripsi' => 'Villa QA baru',
            'kapasitas_tamu' => 6,
            'jumlah_kamar' => 2,
            'jumlah_kamar_mandi' => 2,
            'jam_checkin' => '14:00',
            'jam_checkout' => '12:00',
            'harga_weekday' => 850000,
            'harga_weekend' => 1150000,
            'hari_weekend' => [5, 6],
            'min_malam' => 1,
            'kode_prefix' => 'QAB',
            'status' => VillaStatus::Aktif->value,
            'amenities' => [$amenity->id],
            'faq_raw' => "Ada water heater?|Ya, tersedia 24 jam.",
        ])->assertSessionHasNoErrors();

        $newVilla = Villa::query()->where('slug', 'villa-dieng-qa-baru')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.villas.photos.store', $newVilla), [
            'photos' => [
                UploadedFile::fake()->image('foto1.jpg', 1800, 1200),
                UploadedFile::fake()->image('foto2.png', 1000, 750),
            ],
            'alt_text' => 'Foto QA',
        ])->assertSessionHasNoErrors();

        $photos = $newVilla->photos()->get();
        $this->assertCount(2, $photos);
        Storage::disk('public')->assertExists($photos[0]->path);
        Storage::disk('public')->assertExists($photos[0]->thumb_path);
        $this->assertStringEndsWith('.webp', $photos[0]->path);

        $this->actingAs($admin)->post(route('admin.villas.photos.cover', [$newVilla, $photos[1]]))->assertSessionHasNoErrors();
        $this->assertTrue($photos[1]->fresh()->is_cover);

        $this->actingAs($admin)->delete(route('admin.villas.photos.destroy', [$newVilla, $photos[1]]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($photos[1]->path);
        $this->assertTrue($photos[0]->fresh()->is_cover); // Fallback cover otomatis pindah ke foto tersisa!

        // Ulasan tamu manual CRUD
        $this->actingAs($admin)->post(route('admin.villas.reviews.store', $newVilla), [
            'nama_tamu' => 'Tamu QA',
            'rating' => 5,
            'komentar' => 'Sangat bersih dan hangat!',
            'sumber' => 'Google',
            'is_published' => '1',
            'is_featured' => '1',
        ])->assertSessionHasNoErrors();

        $rev = VillaReview::query()->where('villa_id', $newVilla->id)->firstOrFail();
        $this->actingAs($admin)->post(route('admin.villas.reviews.toggle', [$newVilla, $rev]))->assertSessionHasNoErrors();
        $this->assertFalse($rev->fresh()->is_published);
        $this->actingAs($admin)->delete(route('admin.villas.reviews.destroy', [$newVilla, $rev]))->assertSessionHasNoErrors();

        // 4. Master Amenities CRUD & Guest Edit
        $this->actingAs($admin)->post(route('admin.amenities.store'), [
            'nama' => 'Jacuzzi Air Hangat',
            'ikon' => 'flame',
            'urutan' => 20,
        ])->assertSessionHasNoErrors();

        $guest = $manualBooking->guest;
        $this->actingAs($admin)->put(route('admin.guests.update', $guest), [
            'nama' => 'Pelanggan Telepon Edit',
            'wa_number' => '0813-5555-4444',
            'kota' => 'Semarang',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Semarang', $guest->fresh()->kota);

        // 5. Owner Settings, Test Telegram, User CRUD, & Soft Delete Villa
        $this->actingAs($owner)->put(route('admin.settings.update'), [
            'site_name' => 'Villa Dieng QA',
            'site_tagline' => 'Nyaman di Dieng',
            'site_address' => 'Dieng Wetan',
            'wa_global' => '089680551957',
            'bank_accounts_raw' => "BCA|1234567890|Owner Dieng",
            'biaya_admin_default' => 25000,
            'dp_mode' => 'persen',
            'dp_value' => 30,
            'batas_pelunasan_hari' => 7,
            'batas_reschedule_hari' => 7,
            'batas_batal_hari' => 7,
            'kode_prefix_default' => 'DNG',
            'telegram_enabled' => '1',
            'telegram_bot_token' => '123456:TESTTOKEN',
            'telegram_chat_id' => '987654321',
            'meta_pixel_id' => '11223344',
            'ga4_measurement_id' => 'G-QA12345',
            'wa_template_guest' => Setting::getValue('wa_template_guest'),
            ...collect(range(1, 12))->mapWithKeys(fn ($i) => ["wa_template_b{$i}" => Setting::getValue("wa_template_b{$i}")])->all(),
        ])->assertSessionHasNoErrors();

        $this->assertSame('6289680551957', Setting::getValue('wa_global'));
        $this->actingAs($owner)->post(route('admin.settings.test-telegram'))->assertSessionHasNoErrors();

        $this->actingAs($owner)->post(route('admin.users.store'), [
            'name' => 'Admin Baru',
            'email' => 'admin2@villadieng.local',
            'password' => 'Secret123!',
            'role' => UserRole::Admin->value,
        ])->assertSessionHasNoErrors();

        $admin2 = User::query()->where('email', 'admin2@villadieng.local')->firstOrFail();
        $this->actingAs($owner)->put(route('admin.users.update', $admin2), [
            'name' => 'Admin Dua Edit',
            'role' => UserRole::Admin->value,
            'is_active' => '0',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($admin2->fresh()->is_active);

        // Owner hapus villa QA baru (tidak punya booking aktif -> berhasil & slug direname agar bisa dipakai ulang)
        $this->actingAs($owner)->delete(route('admin.villas.destroy', $newVilla))->assertSessionHasNoErrors();
        $this->assertSoftDeleted('villas', ['id' => $newVilla->id]);
        $this->assertStringContainsString('-deleted-'.$newVilla->id, Villa::withTrashed()->find($newVilla->id)->slug);

        // Villa dengan booking aktif dilarang dihapus
        $this->actingAs($owner)->delete(route('admin.villas.destroy', $v))->assertSessionHasErrors('villa');
    }

    public function test_all_admin_pages_reschedule_cancel_ktp_and_dashboard_action_panels_render_cleanly(): void
    {
        Queue::fake();

        $owner = User::query()->where('email', 'owner@villadieng.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@villadieng.local')->firstOrFail();
        $villas = Villa::query()->where('status', VillaStatus::Aktif)->orderBy('id')->get();
        $v1 = $villas[0];
        $v2 = $villas[1] ?? $v1;

        $today = now('Asia/Jakarta')->startOfDay();
        $tomorrow = $today->copy()->addDay()->toDateString();
        $dayAfterTomorrow = $today->copy()->addDays(2)->toDateString();

        // 1. Fresh draft (guest_id = null)
        $draftResp = $this->postJson('/api/drafts', [
            'villa_slug' => $v1->slug,
            'checkin_date' => $today->copy()->addDays(40)->toDateString(),
            'checkout_date' => $today->copy()->addDays(41)->toDateString(),
            'jumlah_tamu' => 2,
            'nama' => 'Draft Tanpa Guest',
            'wa_number' => '081111111111',
        ])->assertStatus(201);

        // 2. Dua waiting booking tumpang tindih + satu sudah melewati batas DP
        $waitIn = $today->copy()->addDays(45)->toDateString();
        $waitOut = $today->copy()->addDays(46)->toDateString();
        $wait1 = $this->postJson('/api/drafts', [
            'villa_slug' => $v1->slug,
            'checkin_date' => $waitIn,
            'checkout_date' => $waitOut,
            'jumlah_tamu' => 2,
            'nama' => 'Tunggu Satu',
            'wa_number' => '081222222221',
        ])->assertStatus(201)->json('draft_token');
        $wait2 = $this->postJson('/api/drafts', [
            'villa_slug' => $v1->slug,
            'checkin_date' => $waitIn,
            'checkout_date' => $waitOut,
            'jumlah_tamu' => 2,
            'nama' => 'Tunggu Dua',
            'wa_number' => '081222222222',
        ])->assertStatus(201)->json('draft_token');

        $bWait1 = Booking::query()->where('draft_token', $wait1)->firstOrFail();
        $bWait2 = Booking::query()->where('draft_token', $wait2)->firstOrFail();

        $this->actingAs($admin)->post(route('admin.bookings.waiting', $bWait1), ['dp_nominal' => 300000])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.bookings.waiting', $bWait2), ['dp_nominal' => 300000])->assertSessionHasNoErrors();
        $bWait1->forceFill(['batas_dp_at' => now('Asia/Jakarta')->subHours(2)])->save();

        // 3. Terkonfirmasi check-in besok tanpa KTP + batas pelunasan hari ini (H-7 panel & H-1 KTP panel)
        $this->actingAs($admin)->post(route('admin.bookings.store'), [
            'villa_id' => $v2->id,
            'checkin_date' => $tomorrow,
            'checkout_date' => $dayAfterTomorrow,
            'jumlah_tamu' => 2,
            'nama' => 'Tamu H-1 KTP & Pelunasan',
            'wa_number' => '081333333333',
            'sumber' => 'manual',
            'confirm_dp' => '1',
            'dp_paid_nominal' => 300000,
            'issue_code' => '1',
        ])->assertSessionHasNoErrors();

        $bConf = Booking::query()->where('guest_wa_draft', '6281333333333')->firstOrFail();
        $bConf->forceFill(['batas_pelunasan_at' => $today])->save();

        // 4. Render Dashboard -> semua 5 panel Perlu Tindakan aktif & tidak memicu LazyLoadingViolationException
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($draftResp->json('draft_token'))
            ->assertSee('Draft Baru Belum Diproses')
            ->assertSee('Potensi Tumpang Tindih Menunggu DP')
            ->assertSee('DP Lewat Batas Waktu')
            ->assertSee('Pelunasan H-7 Jatuh Tempo / Lewat')
            ->assertSee('Check-in Hari Ini / H-1 Belum Ada KTP');

        // 5. Upload KTP & verifikasi signed route dokumen + reschedule + cancel
        $this->actingAs($admin)->post(route('admin.documents.store'), [
            'booking_id' => $bConf->id,
            'guest_id' => $bConf->guest_id,
            'jenis' => 'ktp',
            'file' => UploadedFile::fake()->image('ktp-h1.jpg', 800, 500),
        ])->assertSessionHasNoErrors();

        $doc = GuestDocument::query()->where('booking_id', $bConf->id)->firstOrFail();
        $signedDocUrl = URL::temporarySignedRoute('admin.documents.view', now()->addMinutes(5), ['document' => $doc->id]);
        $this->actingAs($admin)->get($signedDocUrl)->assertOk();

        // Reschedule pada H+1 ditolak aturan H-7; buat booking H+30 untuk menguji reschedule & cancel
        $this->actingAs($admin)->post(route('admin.bookings.reschedule', $bConf), [
            'checkin_date' => $today->copy()->addDays(50)->toDateString(),
            'checkout_date' => $today->copy()->addDays(51)->toDateString(),
        ])->assertSessionHasErrors('booking');

        $farIn = $today->copy()->addDays(30)->toDateString();
        $farOut = $today->copy()->addDays(31)->toDateString();
        $this->actingAs($admin)->post(route('admin.bookings.store'), [
            'villa_id' => $v2->id,
            'checkin_date' => $farIn,
            'checkout_date' => $farOut,
            'jumlah_tamu' => 2,
            'nama' => 'Tamu Reschedule',
            'wa_number' => '081344444444',
            'sumber' => 'manual',
            'confirm_dp' => '1',
            'dp_paid_nominal' => 300000,
            'issue_code' => '1',
        ])->assertSessionHasNoErrors();
        $bRes = Booking::query()->where('guest_wa_draft', '6281344444444')->firstOrFail();

        $resIn = $today->copy()->addDays(50)->toDateString();
        $resOut = $today->copy()->addDays(51)->toDateString();
        $this->actingAs($admin)->post(route('admin.bookings.reschedule', $bRes), [
            'checkin_date' => $resIn,
            'checkout_date' => $resOut,
        ])->assertSessionHasNoErrors();

        $this->assertSame($resIn, $bRes->fresh()->checkin_date->toDateString());
        $this->assertDatabaseMissing('booking_nights', ['booking_id' => $bRes->id, 'tanggal' => $farIn]);

        $this->actingAs($admin)->post(route('admin.bookings.cancel', $bRes), [
            'cancelled_by' => 'tamu',
            'alasan' => 'Perubahan jadwal tamu QA',
            'custom_refund_nominal' => 150000,
        ])->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Dibatalkan, $bRes->fresh()->status);
        $this->assertDatabaseMissing('booking_nights', ['booking_id' => $bRes->id, 'tanggal' => $resIn]);

        // 6. Halaman statis publik + semua halaman admin & RBAC Owner-only render bersih tanpa error
        foreach (['/tentang', '/kontak', '/kebijakan', '/sitemap.xml'] as $pubRoute) {
            $this->get($pubRoute)->assertOk();
        }

        $guest = Guest::query()->firstOrFail();
        foreach ([
            route('admin.bookings.index'),
            route('admin.bookings.create'),
            route('admin.bookings.show', $bConf),
            route('admin.calendar.index'),
            route('admin.villas.index'),
            route('admin.villas.create'),
            route('admin.villas.edit', $v1),
            route('admin.guests.index'),
            route('admin.guests.show', $guest),
            route('admin.amenities.index'),
        ] as $adminRoute) {
            $this->actingAs($admin)->get($adminRoute)->assertOk();
        }

        // Admin dilarang akses pengaturan, manajemen pengguna, & log aktivitas (khusus Owner)
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.activity-logs.index'))->assertForbidden();

        // Owner dapat membuka Pengaturan, Manajemen Pengguna, & Log Aktivitas
        foreach ([
            route('admin.settings.edit'),
            route('admin.users.index'),
            route('admin.activity-logs.index'),
        ] as $ownerRoute) {
            $this->actingAs($owner)->get($ownerRoute)->assertOk();
        }
    }
}
