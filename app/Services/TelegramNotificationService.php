<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramNotificationService
{
    public function isConfigured(): bool
    {
        $enabled = Setting::getValue('telegram_enabled', '0') === '1';
        $token = trim((string) Setting::getValue('telegram_bot_token', ''));
        $chatId = trim((string) Setting::getValue('telegram_chat_id', ''));

        return $enabled && $token !== '' && $chatId !== '';
    }

    public function sendRaw(string $text, bool $ignoreEnabledFlag = false): bool
    {
        $token = trim((string) Setting::getValue('telegram_bot_token', ''));
        $chatId = trim((string) Setting::getValue('telegram_chat_id', ''));
        $enabled = Setting::getValue('telegram_enabled', '0') === '1';

        if ((! $ignoreEnabledFlag && ! $enabled) || $token === '' || $chatId === '') {
            return false;
        }

        try {
            $response = Http::timeout(5)
                ->asForm()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if (! $response->successful()) {
                Log::warning('Telegram API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Telegram notification failed: '.$e->getMessage());

            return false;
        }
    }

    public function sendNewDraft(Booking $booking): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $booking->loadMissing(['villa', 'guest']);
        $url = url("/admin/bookings/{$booking->id}");

        $lines = [
            '<b>Draft Booking Baru</b>',
            'ID Draft: <code>'.e($booking->draft_token).'</code>',
            'Villa: '.e($booking->villa?->nama ?? '-'),
            'Tanggal: '.$booking->checkin_date->format('d M Y').' - '.$booking->checkout_date->format('d M Y')." ({$booking->malam} malam)",
            'Tamu: '.$booking->jumlah_tamu.' orang | '.e($booking->displayGuestName()),
            'WA: '.e($booking->displayGuestWa()),
            'Est. Total: Rp '.number_format($booking->total, 0, ',', '.'),
        ];

        if (trim((string) $booking->catatan_tamu) !== '') {
            $lines[] = 'Catatan: '.e($booking->catatan_tamu);
        }

        $lines[] = "<a href=\"{$url}\">Buka Detail Booking</a>";

        $sent = $this->sendRaw(implode("\n", $lines));

        if ($sent) {
            $booking->forceFill(['telegram_notified_at' => now()])->saveQuietly();
        }

        return $sent;
    }

    public function sendBruteForceAlert(string $email, string $ip): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $msg = "<b>Peringatan Keamanan Login</b>\n"
            .'Percobaan login admin gagal berulang (rate-limit tercapai).'
            ."\nEmail: <code>".e($email).'</code>'
            ."\nIP: <code>".e($ip).'</code>'
            ."\nWaktu: ".now('Asia/Jakarta')->format('d M Y H:i:s').' WIB';

        $this->sendRaw($msg);
    }

    public function sendTestMessage(): bool
    {
        return $this->sendRaw(
            '<b>Tes Notifikasi Telegram</b>'
            ."\nBot notifikasi Villa Dieng terhubung dengan baik ("
            .now('Asia/Jakarta')->format('d M Y H:i').' WIB).',
            ignoreEnabledFlag: true
        );
    }
}
