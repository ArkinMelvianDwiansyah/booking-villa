<?php

namespace App\Services;

use App\Models\PriceOverride;
use App\Models\Setting;
use App\Models\Villa;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class PricingService
{
    public const TZ = 'Asia/Jakarta';

    public function todayWib(): Carbon
    {
        return Carbon::today(self::TZ);
    }

    public function formatShortPrice(int $price): string
    {
        if ($price >= 1_000_000) {
            $jt = $price / 1_000_000;
            $formatted = fmod($jt, 1.0) === 0.0
                ? number_format($jt, 0, ',', '.')
                : rtrim(rtrim(number_format($jt, 2, ',', '.'), '0'), ',');

            return $formatted.'jt';
        }

        if ($price >= 1_000) {
            return number_format($price / 1_000, 0, ',', '.').'rb';
        }

        return (string) $price;
    }

    public function formatRupiah(int $amount): string
    {
        return number_format($amount, 0, ',', '.');
    }

    /**
     * Harga harian pada tanggal berjalan (WIB).
     */
    public function priceToday(Villa $villa, ?Collection $overrides = null): int
    {
        return $this->priceForDate($villa, $this->todayWib(), $overrides);
    }

    /**
     * Harga per malam untuk satu tanggal tertentu (WIB).
     */
    public function priceForDate(Villa $villa, Carbon $date, ?Collection $overrides = null): int
    {
        $dateStr = $date->toDateString();
        $override = $this->findOverrideForDate($villa, $dateStr, $overrides);

        if ($override !== null) {
            return (int) $override->harga;
        }

        $weekendDays = array_map('intval', $villa->hari_weekend ?? [5, 6]);

        return in_array($date->dayOfWeekIso, $weekendDays, true)
            ? (int) $villa->harga_weekend
            : (int) $villa->harga_weekday;
    }

    /**
     * Minimal malam efektif berdasarkan tanggal check-in.
     */
    public function effectiveMinNights(Villa $villa, Carbon $checkinDate, ?Collection $overrides = null): int
    {
        $override = $this->findOverrideForDate($villa, $checkinDate->toDateString(), $overrides);

        if ($override !== null && $override->min_malam !== null) {
            return max(1, (int) $override->min_malam);
        }

        return max(1, (int) $villa->min_malam);
    }

    /**
     * Rincian kalkulasi harga penuh untuk rentang [checkin, checkout).
     *
     * @return array{
     *   checkin: string,
     *   checkout: string,
     *   malam: int,
     *   min_malam: int,
     *   nights: list<array{date:string, label:string, price:int}>,
     *   subtotal: int,
     *   biaya_admin: int,
     *   biaya_tambahan: int,
     *   total: int,
     *   dp_nominal: int,
     *   sisa_pelunasan: int,
     *   deposit_nominal: int|null,
     *   deposit_catatan: string|null,
     * }
     */
    public function calculateQuote(
        Villa $villa,
        Carbon $checkin,
        Carbon $checkout,
        ?int $customAdminFee = null,
        int $extraFee = 0,
    ): array {
        $start = $checkin->copy()->startOfDay();
        $end = $checkout->copy()->startOfDay();

        $overrides = $villa->relationLoaded('priceOverrides')
            ? $villa->priceOverrides
            : $villa->priceOverrides()
                ->where('tanggal_mulai', '<=', $end->copy()->subDay()->toDateString())
                ->where('tanggal_selesai', '>=', $start->toDateString())
                ->get();

        $weekendDays = array_map('intval', $villa->hari_weekend ?? [5, 6]);
        $nights = [];
        $subtotal = 0;

        foreach (CarbonPeriod::create($start, $end->copy()->subDay()) as $nightDate) {
            $override = $this->findOverrideForDate($villa, $nightDate->toDateString(), $overrides);
            $isOverride = $override !== null;
            $isWeekend = ! $isOverride && in_array($nightDate->dayOfWeekIso, $weekendDays, true);
            $price = $isOverride
                ? (int) $override->harga
                : ($isWeekend ? (int) $villa->harga_weekend : (int) $villa->harga_weekday);
            $subtotal += $price;
            $nights[] = [
                'date' => $nightDate->toDateString(),
                'label' => $nightDate->translatedFormat('D, d M Y'),
                'price' => $price,
                'is_weekend' => $isWeekend,
                'is_override' => $isOverride,
            ];
        }

        $biayaAdmin = $customAdminFee ?? (int) Setting::getValue('biaya_admin_default', 25000);
        $total = $subtotal + $extraFee + $biayaAdmin;
        $dp = $this->calculateDp($total);

        return [
            'checkin' => $start->toDateString(),
            'checkout' => $end->toDateString(),
            'malam' => count($nights),
            'min_malam' => $this->effectiveMinNights($villa, $start, $overrides),
            'nights' => $nights,
            'subtotal' => $subtotal,
            'biaya_admin' => $biayaAdmin,
            'biaya_tambahan' => $extraFee,
            'total' => $total,
            'dp_nominal' => $dp,
            'sisa_pelunasan' => max(0, $total - $dp),
            'deposit_nominal' => $villa->deposit_nominal,
            'deposit_catatan' => $villa->deposit_catatan,
        ];
    }

    public function calculateDp(int $total): int
    {
        $mode = (string) Setting::getValue('dp_mode', 'persen');
        $value = (int) Setting::getValue('dp_value', 30);

        if ($total <= 0 || $value <= 0) {
            return 0;
        }

        if ($mode === 'nominal') {
            return min($total, $value);
        }

        return (int) round($total * ($value / 100), 0, PHP_ROUND_HALF_UP);
    }

    /**
     * Selisih hari dari hari ini (WIB) menuju check-in.
     * Bernilai +7 saat tepat H-7, +6 saat H-6, negatif jika sudah lewat.
     */
    public function daysUntilCheckin(Carbon $checkinDate): int
    {
        return (int) $this->todayWib()->diffInDays($checkinDate->copy()->timezone(self::TZ)->startOfDay(), false);
    }

    public function canReschedule(Carbon $checkinDate): bool
    {
        $limit = (int) Setting::getValue('batas_reschedule_hari', 7);

        return $this->daysUntilCheckin($checkinDate) >= $limit;
    }

    public function calculateCancelRefund(
        Carbon $checkinDate,
        int $totalPaidRental,
        int $biayaAdmin,
        bool $cancelledByHost = false,
    ): int {
        if ($cancelledByHost) {
            return max(0, $totalPaidRental);
        }

        $limit = (int) Setting::getValue('batas_batal_hari', 7);
        if ($this->daysUntilCheckin($checkinDate) >= $limit) {
            return max(0, $totalPaidRental - $biayaAdmin);
        }

        return 0;
    }

    public function computePaymentDeadline(Carbon $checkinDate): Carbon
    {
        $limitDays = (int) Setting::getValue('batas_pelunasan_hari', 7);
        $deadline = $checkinDate->copy()->timezone(self::TZ)->startOfDay()->subDays($limitDays);
        $today = $this->todayWib();

        return $deadline->lessThan($today) ? $today : $deadline;
    }

    private function findOverrideForDate(Villa $villa, string $dateStr, ?Collection $overrides = null): ?PriceOverride
    {
        if ($overrides !== null) {
            return $overrides->first(function (PriceOverride $o) use ($dateStr) {
                return $o->tanggal_mulai->toDateString() <= $dateStr
                    && $o->tanggal_selesai->toDateString() >= $dateStr;
            });
        }

        return $villa->priceOverrides()
            ->whereDate('tanggal_mulai', '<=', $dateStr)
            ->whereDate('tanggal_selesai', '>=', $dateStr)
            ->first();
    }
}
