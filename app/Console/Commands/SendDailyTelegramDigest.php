<?php

namespace App\Console\Commands;

use App\Services\DashboardActionService;
use App\Services\TelegramNotificationService;
use Illuminate\Console\Command;

class SendDailyTelegramDigest extends Command
{
    protected $signature = 'bookings:send-daily-telegram-digest';

    protected $description = 'Kirim ringkasan operasional harian (DP jatuh tempo, pelunasan H-7, check-in H-1 tanpa KTP) ke Telegram Admin';

    public function handle(DashboardActionService $actions, TelegramNotificationService $telegram): int
    {
        if (! $telegram->isConfigured()) {
            $this->line('Telegram belum diaktifkan/dikonfigurasi.');

            return self::SUCCESS;
        }

        $summary = $actions->getActionSummary();

        $sections = [];

        if ($summary['unpaid_near_deadline']->isNotEmpty()) {
            $items = $summary['unpaid_near_deadline']
                ->take(10)
                ->map(fn ($b) => '• '.e($b->kode_booking ?: $b->draft_token).' ('.e($b->villa?->nama).') - '.e($b->displayGuestName()))
                ->implode("\n");
            $sections[] = "<b>Pelunasan Jatuh Tempo / H-7 ({$summary['unpaid_near_deadline']->count()})</b>\n{$items}";
        }

        if ($summary['overdue_dp']->isNotEmpty()) {
            $items = $summary['overdue_dp']
                ->take(10)
                ->map(fn ($b) => '• '.e($b->draft_token).' ('.e($b->villa?->nama).') - '.e($b->displayGuestName()))
                ->implode("\n");
            $sections[] = "<b>DP Melewati Batas Waktu ({$summary['overdue_dp']->count()})</b>\n{$items}";
        }

        if ($summary['missing_ktp_checkins']->isNotEmpty()) {
            $items = $summary['missing_ktp_checkins']
                ->take(10)
                ->map(fn ($b) => '• '.e($b->kode_booking ?: $b->draft_token).' check-in '.$b->checkin_date->format('d M').' - '.e($b->displayGuestName()))
                ->implode("\n");
            $sections[] = "<b>Check-in Hari Ini/Besok Belum Ada KTP ({$summary['missing_ktp_checkins']->count()})</b>\n{$items}";
        }

        if ($sections === []) {
            $this->info('Tidak ada item mendesak hari ini.');

            return self::SUCCESS;
        }

        $header = '<b>Ringkasan Operasional Villa - '.now('Asia/Jakarta')->format('d M Y')."</b>\n";
        $footer = "\n<a href=\"".url('/admin').'">Buka Dashboard Admin</a>';

        $telegram->sendRaw($header."\n".implode("\n\n", $sections)."\n".$footer);
        $this->info('Ringkasan harian Telegram terkirim.');

        return self::SUCCESS;
    }
}
