<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\ImageOptimizationService;
use App\Services\TelegramNotificationService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage', Setting::class);

        $keys = [
            'site_name', 'site_tagline', 'site_address', 'site_latitude', 'site_longitude',
            'wa_global', 'instagram_url', 'facebook_url', 'x_url', 'tiktok_url', 'youtube_url',
            'site_logo_dark_path', 'site_logo_light_path', 'site_favicon_path',
            'bank_accounts', 'biaya_admin_default', 'dp_mode', 'dp_value',
            'batas_pelunasan_hari', 'batas_reschedule_hari', 'batas_batal_hari', 'kode_prefix_default',
            'kebijakan_booking_md', 'kebijakan_privasi_md',
            'telegram_enabled', 'telegram_chat_id', 'meta_pixel_id', 'ga4_measurement_id',
            'wa_template_guest',
            'wa_template_b1', 'wa_template_b2', 'wa_template_b3', 'wa_template_b4',
            'wa_template_b5', 'wa_template_b6', 'wa_template_b7', 'wa_template_b8',
            'wa_template_b9', 'wa_template_b10', 'wa_template_b11', 'wa_template_b12',
        ];

        $settings = [];
        foreach ($keys as $key) {
            $settings[$key] = Setting::getValue($key, '');
        }

        return view('admin.settings.edit', [
            'settings' => $settings,
            'hasTelegramToken' => trim((string) Setting::getValue('telegram_bot_token', '')) !== '',
        ]);
    }

    public function update(Request $request, ActivityLogger $logger, ImageOptimizationService $images): RedirectResponse
    {
        Gate::authorize('manage', Setting::class);

        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'site_address' => ['nullable', 'string', 'max:255'],
            'site_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'site_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'wa_global' => ['required', 'string', 'max:25'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'x_url' => ['nullable', 'url', 'max:255'],
            'tiktok_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'logo_dark' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'logo_light' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'favicon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'reset_logo_dark' => ['nullable', 'boolean'],
            'reset_logo_light' => ['nullable', 'boolean'],
            'reset_favicon' => ['nullable', 'boolean'],
            'bank_accounts' => ['nullable', 'array'],
            'bank_accounts.*.bank' => ['nullable', 'string', 'max:60'],
            'bank_accounts.*.number' => ['nullable', 'string', 'max:60'],
            'bank_accounts.*.holder' => ['nullable', 'string', 'max:120'],
            'bank_accounts_raw' => ['nullable', 'string'],
            'biaya_admin_default' => ['required', 'integer', 'min:0'],
            'dp_mode' => ['required', 'in:persen,nominal'],
            'dp_value' => ['required', 'integer', 'min:0'],
            'batas_pelunasan_hari' => ['required', 'integer', 'min:1', 'max:60'],
            'batas_reschedule_hari' => ['required', 'integer', 'min:1', 'max:60'],
            'batas_batal_hari' => ['required', 'integer', 'min:1', 'max:60'],
            'kode_prefix_default' => ['required', 'alpha_num', 'max:10'],
            'kebijakan_booking_md' => ['nullable', 'string'],
            'kebijakan_privasi_md' => ['nullable', 'string'],
            'telegram_enabled' => ['nullable', 'boolean'],
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
            'meta_pixel_id' => ['nullable', 'string', 'max:50'],
            'ga4_measurement_id' => ['nullable', 'string', 'max:50'],
            'wa_template_guest' => ['required', 'string'],
            'wa_template_b1' => ['required', 'string'],
            'wa_template_b2' => ['required', 'string'],
            'wa_template_b3' => ['required', 'string'],
            'wa_template_b4' => ['required', 'string'],
            'wa_template_b5' => ['required', 'string'],
            'wa_template_b6' => ['required', 'string'],
            'wa_template_b7' => ['required', 'string'],
            'wa_template_b8' => ['required', 'string'],
            'wa_template_b9' => ['required', 'string'],
            'wa_template_b10' => ['required', 'string'],
            'wa_template_b11' => ['required', 'string'],
            'wa_template_b12' => ['required', 'string'],
        ]);

        // Prioritaskan input repeater terstruktur, fallback ke textarea lama agar tetap kompatibel
        $banks = [];
        if ($request->has('bank_accounts') && is_array($data['bank_accounts'] ?? null)) {
            foreach ($data['bank_accounts'] as $row) {
                $bank = trim((string) ($row['bank'] ?? ''));
                $number = trim((string) ($row['number'] ?? ''));
                $holder = trim((string) ($row['holder'] ?? ''));
                if ($bank !== '' && $number !== '') {
                    $banks[] = [
                        'bank' => $bank,
                        'number' => $number,
                        'holder' => $holder,
                    ];
                }
            }
        } else {
            foreach (preg_split("/\r\n|\n|\r/", trim((string) ($data['bank_accounts_raw'] ?? ''))) as $line) {
                if (! str_contains($line, '|')) {
                    continue;
                }
                $parts = array_map('trim', explode('|', $line, 3));
                if (($parts[0] ?? '') !== '' && ($parts[1] ?? '') !== '') {
                    $banks[] = [
                        'bank' => $parts[0],
                        'number' => $parts[1],
                        'holder' => $parts[2] ?? '',
                    ];
                }
            }
        }

        $plainKeys = [
            'site_name', 'site_tagline', 'site_address', 'site_latitude', 'site_longitude',
            'instagram_url', 'facebook_url', 'x_url', 'tiktok_url', 'youtube_url',
            'biaya_admin_default', 'dp_mode', 'dp_value',
            'batas_pelunasan_hari', 'batas_reschedule_hari', 'batas_batal_hari',
            'kebijakan_booking_md', 'kebijakan_privasi_md',
            'telegram_chat_id', 'meta_pixel_id', 'ga4_measurement_id',
            'wa_template_guest',
            'wa_template_b1', 'wa_template_b2', 'wa_template_b3', 'wa_template_b4',
            'wa_template_b5', 'wa_template_b6', 'wa_template_b7', 'wa_template_b8',
            'wa_template_b9', 'wa_template_b10', 'wa_template_b11', 'wa_template_b12',
        ];

        foreach ($plainKeys as $key) {
            Setting::setValue($key, $data[$key] ?? '');
        }

        Setting::setValue('wa_global', PhoneNormalizer::tryNormalize($data['wa_global']) ?? $data['wa_global']);
        Setting::setValue('kode_prefix_default', strtoupper($data['kode_prefix_default']));
        Setting::setValue('bank_accounts', $banks);
        Setting::setValue('telegram_enabled', $request->boolean('telegram_enabled') ? '1' : '0');

        if (trim((string) ($data['telegram_bot_token'] ?? '')) !== '') {
            Setting::setValue('telegram_bot_token', trim($data['telegram_bot_token']), encrypted: true);
        }

        // Logo Hitam / Terang & Favicon
        $this->syncBrandAsset($request, $images, 'logo_dark', 'site_logo_dark_path', 'reset_logo_dark', 'logo-dark', 640, false);
        $this->syncBrandAsset($request, $images, 'logo_light', 'site_logo_light_path', 'reset_logo_light', 'logo-light', 640, false);
        $this->syncBrandAsset($request, $images, 'favicon', 'site_favicon_path', 'reset_favicon', 'favicon', 128, true);

        $logger->log('update_settings', 'setting', actor: $request->user());

        return back()->with('success', 'Pengaturan situs berhasil disimpan.');
    }

    private function syncBrandAsset(
        Request $request,
        ImageOptimizationService $images,
        string $inputKey,
        string $settingKey,
        string $resetKey,
        string $prefix,
        int $maxWidth,
        bool $asPng,
    ): void {
        $current = (string) Setting::getValue($settingKey, '');

        if ($request->boolean($resetKey)) {
            $images->deleteBrandAsset($current);
            Setting::setValue($settingKey, '');

            return;
        }

        if ($request->hasFile($inputKey)) {
            $newPath = $images->storeBrandAsset($request->file($inputKey), $prefix, $maxWidth, $asPng);
            $images->deleteBrandAsset($current);
            Setting::setValue($settingKey, $newPath);
        }
    }

    public function testTelegram(TelegramNotificationService $telegram): RedirectResponse
    {
        Gate::authorize('manage', Setting::class);

        if ($telegram->sendTestMessage()) {
            return back()->with('success', 'Pesan tes Telegram berhasil dikirim!');
        }

        return back()->withErrors(['telegram' => 'Gagal mengirim pesan tes. Periksa Bot Token & Chat ID Telegram Anda.']);
    }
}
