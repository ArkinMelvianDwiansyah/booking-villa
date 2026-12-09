<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\GuestDocument;
use App\Models\Setting;
use App\Models\User;
use App\Models\Villa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityKtpAndTelegramTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $this->owner = User::query()->where('email', 'owner@villadieng.local')->firstOrFail();
        $this->admin = User::query()->where('email', 'admin@villadieng.local')->firstOrFail();
    }

    public function test_ktp_upload_is_encrypted_signed_only_logged_and_only_owner_can_delete(): void
    {
        $guest = Guest::query()->create(['nama' => 'Siti Aminah', 'wa_number' => '6281288887777']);

        // Tolak file bukan gambar yang disamarkan
        $fakePhp = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1; ?>');
        $this->actingAs($this->admin)->post(route('admin.documents.store'), [
            'guest_id' => $guest->id,
            'jenis' => 'ktp',
            'file' => $fakePhp,
        ])->assertSessionHasErrors('file');

        // Upload gambar KTP asli -> re-encode & terenkripsi
        $validImage = UploadedFile::fake()->image('ktp-siti.jpg', 800, 500);
        $this->actingAs($this->admin)->post(route('admin.documents.store'), [
            'guest_id' => $guest->id,
            'jenis' => 'ktp',
            'file' => $validImage,
        ])->assertSessionHasNoErrors();

        $doc = GuestDocument::query()->where('guest_id', $guest->id)->firstOrFail();
        Storage::disk('local')->assertExists($doc->path);

        // Pastikan isi file di disk bukan raw JPEG header (FF D8 FF)
        $storedBytes = Storage::disk('local')->get($doc->path);
        $this->assertFalse(str_starts_with($storedBytes, "\xFF\xD8\xFF"));

        // Tanpa signature ditolak 403
        $this->actingAs($this->admin)->get("/admin/documents/{$doc->id}/view")->assertStatus(403);

        // Dengan signed URL valid -> stream gambar + header keamanan + tercatat di activity_logs
        $signedUrl = URL::temporarySignedRoute('admin.documents.view', now()->addMinutes(5), ['document' => $doc->id]);
        $resp = $this->actingAs($this->admin)->get($signedUrl);
        $resp->assertOk();
        $resp->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $resp->headers->get('Cache-Control'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'aksi' => 'view_ktp',
            'entitas' => 'guest_document',
            'entitas_id' => $doc->id,
        ]);

        // Admin dilarang hapus KTP (403)
        $this->actingAs($this->admin)->delete(route('admin.documents.destroy', $doc))->assertStatus(403);

        // Owner dapat menghapus KTP (hapus record + file fisik + tercatat di log)
        $docPath = $doc->path;
        $this->actingAs($this->owner)->delete(route('admin.documents.destroy', $doc))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($docPath);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->owner->id,
            'aksi' => 'delete_ktp',
            'entitas_id' => $doc->id,
        ]);
    }

    public function test_rbac_blocks_admin_from_owner_routes_and_inactive_user_is_logged_out(): void
    {
        $this->actingAs($this->admin)->get(route('admin.settings.edit'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('admin.activity-logs.index'))->assertStatus(403);

        $this->actingAs($this->owner)->get(route('admin.settings.edit'))->assertOk();
        $this->actingAs($this->owner)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($this->owner)->get(route('admin.activity-logs.index'))->assertOk();

        // User yang dinonaktifkan otomatis di-logout saat mengakses dashboard
        $this->admin->update(['is_active' => false]);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_telegram_bruteforce_alert_and_daily_digest_command(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        Setting::setValue('telegram_enabled', '1');
        Setting::setValue('telegram_bot_token', '999:FAKE_BOT_TOKEN', encrypted: true);
        Setting::setValue('telegram_chat_id', '123456789');

        // 1. Simulasi 5x gagal login -> memicu brute force alert ke Telegram
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.submit'), [
                'email' => 'owner@villadieng.local',
                'password' => 'wrong-password',
            ]);
        }

        Http::assertSent(fn ($request) => str_contains($request->url(), 'sendMessage')
            && str_contains((string) ($request['text'] ?? ''), 'Peringatan Keamanan Login'));

        // 2. Simulasi booking H-1 tanpa KTP & H-7 belum lunas -> command digest mengirim ringkasan
        $villa = Villa::query()->firstOrFail();
        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        Booking::query()->create([
            'draft_token' => 'DRF-DIGEST1',
            'kode_booking' => 'DNG-261209-AAAA',
            'villa_id' => $villa->id,
            'guest_name_draft' => 'Tamu Besok',
            'guest_wa_draft' => '6281999888777',
            'checkin_date' => $tomorrow,
            'checkout_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'malam' => 1,
            'jumlah_tamu' => 2,
            'status' => BookingStatus::Terkonfirmasi,
            'status_pembayaran' => PaymentStatus::Dp,
            'sumber' => 'web',
            'harga_sewa_snapshot' => 900000,
            'biaya_admin' => 25000,
            'total' => 925000,
            'dp_nominal' => 300000,
            'batas_pelunasan_at' => now('Asia/Jakarta')->toDateString(),
        ]);

        $this->artisan('bookings:send-daily-telegram-digest')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request->url(), 'sendMessage')
            && str_contains((string) ($request['text'] ?? ''), 'Ringkasan Operasional Villa')
            && str_contains((string) ($request['text'] ?? ''), 'DNG-261209-AAAA'));
    }
}
