<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\Villa;
use App\Support\PhoneNormalizer;

class WhatsAppTemplateService
{
    public function __construct(private readonly PricingService $pricing)
    {
    }

    public function normalizeWaNumber(string $raw): string
    {
        return PhoneNormalizer::tryNormalize($raw) ?? preg_replace('/\D+/', '', $raw) ?? '';
    }

    public function buildWaUrl(string $targetNumber, string $message): string
    {
        $normalized = $this->normalizeWaNumber($targetNumber);

        return 'https://wa.me/'.$normalized.'?text='.rawurlencode($message);
    }

    public function resolveBusinessWaForVilla(?Villa $villa = null): string
    {
        $number = $villa?->wa_number ?: (string) Setting::getValue('wa_global', '6281200000000');

        return $this->normalizeWaNumber($number);
    }

    public function buildGeneralInquiryUrl(?Villa $villa = null): string
    {
        $target = $this->resolveBusinessWaForVilla($villa);
        $message = $villa
            ? "Halo, saya ingin tanya mengenai {$villa->nama}."
            : 'Halo, saya ingin tanya informasi ketersediaan villa di Dieng.';

        return $this->buildWaUrl($target, $message);
    }

    public function renderGuestDraftMessage(Booking $booking): string
    {
        $template = (string) Setting::getValue('wa_template_guest', '');
        $villa = $booking->relationLoaded('villa') ? $booking->villa : $booking->villa()->first();

        $guestNote = trim((string) $booking->catatan_tamu);
        $catatanLine = $guestNote !== '' ? "*Catatan Tamu:*\n{$guestNote}" : '';

        $kapasitas = (int) ($villa?->kapasitas_tamu ?? 0);
        $capacityLine = ($kapasitas > 0 && $booking->jumlah_tamu > $kapasitas)
            ? "*Info Kapasitas:* Jumlah tamu ({$booking->jumlah_tamu} orang) melebihi kapasitas standar ({$kapasitas} orang), mohon info kebijakannya."
            : '';

        $jamCheckin = str_replace(':', '.', substr((string) ($villa?->jam_checkin ?? '14:00:00'), 0, 5)).' WIB';
        $jamCheckout = str_replace(':', '.', substr((string) ($villa?->jam_checkout ?? '12:00:00'), 0, 5)).' WIB';

        $replacements = [
            '{draft_id}' => $booking->draft_token,
            '{nama}' => $booking->displayGuestName(),
            '{wa_tamu}' => $booking->displayGuestWa(),
            '{villa}' => $villa?->nama ?? '-',
            '{checkin}' => $booking->checkin_date->translatedFormat('d M Y'),
            '{checkout}' => $booking->checkout_date->translatedFormat('d M Y'),
            '{jam_checkin}' => $jamCheckin,
            '{jam_checkout}' => $jamCheckout,
            '{malam}' => (string) $booking->malam,
            '{tamu}' => (string) $booking->jumlah_tamu,
            '{kapasitas}' => (string) $kapasitas,
            '{total}' => $this->pricing->formatRupiah((int) $booking->total),
            '{dp}' => $this->pricing->formatRupiah((int) $booking->dp_nominal),
            '{catatan}' => $catatanLine,
            '{catatan_kapasitas}' => $capacityLine,
        ];

        $rendered = strtr($template, $replacements);

        return $this->cleanMessageWhitespace($rendered);
    }

    /**
     * Render salah satu template Admin -> Tamu (`b1` s.d. `b12`).
     *
     * @param  array{alternatif?:string, catatan_selisih?:string, alasan?:string}  $extra
     */
    public function renderAdminTemplate(Booking $booking, string $code, array $extra = []): string
    {
        $code = strtolower(trim($code));
        $template = (string) Setting::getValue("wa_template_{$code}", '');

        $booking->loadMissing(['villa', 'guest', 'payments']);
        $villa = $booking->villa;

        $rekeningList = json_decode((string) Setting::getValue('bank_accounts', '[]'), true) ?: [];
        $rekeningText = collect($rekeningList)
            ->map(fn (array $acc) => trim(($acc['bank'] ?? '').' '.($acc['number'] ?? '').' a.n. '.($acc['holder'] ?? '')))
            ->filter()
            ->implode("\n");

        $jamCheckin = str_replace(':', '.', substr((string) ($villa?->jam_checkin ?? '14:00:00'), 0, 5)).' WIB';
        $jamCheckout = str_replace(':', '.', substr((string) ($villa?->jam_checkout ?? '12:00:00'), 0, 5)).' WIB';

        $infoCheckin = sprintf(
            'Check-in mulai pukul %s, check-out maksimal pukul %s. Alamat: %s',
            $jamCheckin,
            $jamCheckout,
            $villa?->alamat ?? '-'
        );

        $infoDeposit = '';
        if (($booking->deposit_nominal > 0) || ($villa?->deposit_nominal > 0)) {
            $depNom = $booking->deposit_nominal > 0 ? $booking->deposit_nominal : (int) $villa->deposit_nominal;
            $infoDeposit = 'Jaminan kerusakan Rp '.$this->pricing->formatRupiah($depNom).' dititipkan saat check-in dan dikembalikan saat check-out.';
        }

        $replacements = [
            '{draft_id}' => $booking->draft_token,
            '{kode_booking}' => $booking->kode_booking ?: $booking->draft_token,
            '{nama}' => $booking->displayGuestName(),
            '{villa}' => $villa?->nama ?? '-',
            '{checkin}' => $booking->checkin_date->translatedFormat('d M Y'),
            '{checkout}' => $booking->checkout_date->translatedFormat('d M Y'),
            '{jam_checkin}' => $jamCheckin,
            '{jam_checkout}' => $jamCheckout,
            '{malam}' => (string) $booking->malam,
            '{tamu}' => (string) $booking->jumlah_tamu,
            '{kapasitas}' => (string) ($villa?->kapasitas_tamu ?? 0),
            '{subtotal}' => $this->pricing->formatRupiah((int) $booking->harga_sewa_snapshot),
            '{biaya_tambahan}' => $this->pricing->formatRupiah((int) $booking->biaya_tambahan),
            '{biaya_admin}' => $this->pricing->formatRupiah((int) $booking->biaya_admin),
            '{total}' => $this->pricing->formatRupiah((int) $booking->total),
            '{dp}' => $this->pricing->formatRupiah((int) $booking->dp_nominal),
            '{sisa}' => $this->pricing->formatRupiah($booking->remainingBalance()),
            '{batas_dp}' => $booking->batas_dp_at ? $booking->batas_dp_at->translatedFormat('d M Y H:i').' WIB' : 'secepatnya',
            '{batas_pelunasan}' => $booking->batas_pelunasan_at?->translatedFormat('d M Y') ?: '-',
            '{rekening}' => $rekeningText !== '' ? $rekeningText : '-',
            '{refund}' => $this->pricing->formatRupiah((int) $booking->refund_nominal),
            '{info_checkin}' => $infoCheckin,
            '{info_deposit}' => $infoDeposit,
            '{alternatif}' => trim((string) ($extra['alternatif'] ?? '-')),
            '{catatan_selisih}' => trim((string) ($extra['catatan_selisih'] ?? '')),
            '{alasan}' => trim((string) ($extra['alasan'] ?? 'kendala operasional mendesak')),
        ];

        $rendered = strtr($template, $replacements);

        // Hapus baris "- Biaya tambahan: Rp 0" bila biaya tambahan = 0
        if ((int) $booking->biaya_tambahan === 0) {
            $rendered = preg_replace('/^- Biaya tambahan: Rp 0\r?\n?/m', '', $rendered) ?? $rendered;
        }

        return $this->cleanMessageWhitespace($rendered);
    }

    private function cleanMessageWhitespace(string $text): string
    {
        $lines = preg_split("/\r\n|\n|\r/", $text) ?: [];
        $cleaned = [];
        $previousEmpty = false;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                if (! $previousEmpty && count($cleaned) > 0) {
                    $cleaned[] = '';
                    $previousEmpty = true;
                }
                continue;
            }
            $cleaned[] = $line;
            $previousEmpty = false;
        }

        return trim(implode("\n", $cleaned));
    }
}
