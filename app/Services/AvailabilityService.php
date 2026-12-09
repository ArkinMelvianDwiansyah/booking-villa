<?php

namespace App\Services;

use App\Models\BookingNight;
use App\Models\DateBlock;
use App\Models\Villa;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class AvailabilityService
{
    public const TZ = 'Asia/Jakarta';

    public function __construct(private readonly PricingService $pricing)
    {
    }

    public function forgetCalendarCache(int $villaId): void
    {
        $versionKey = "villa_calendar_ver:{$villaId}";
        $current = (int) Cache::get($versionKey, 1);
        Cache::forever($versionKey, $current + 1);
    }

    /**
     * Mengembalikan daftar bulan + data sel kalender publik untuk Alpine.js / SSR.
     *
     * @return list<array{
     *   month_key: string,
     *   label: string,
     *   leading_blanks: int,
     *   days: list<array{
     *     date: string,
     *     day: int,
     *     price: int,
     *     price_short: string,
     *     min_malam: int,
     *     is_available: bool,
     *     reason: string|null,
     *   }>
     * }>
     */
    public function getCalendarMonths(Villa $villa, Carbon $fromMonth, int $months = 2): array
    {
        $months = max(1, min(3, $months));
        $startMonth = $fromMonth->copy()->timezone(self::TZ)->startOfMonth();
        $ver = (int) Cache::get("villa_calendar_ver:{$villa->id}", 1);
        $cacheKey = "villa_calendar:{$villa->id}:v{$ver}:{$startMonth->format('Y-m')}:{$months}";

        return Cache::remember($cacheKey, now()->addSeconds(60), function () use ($villa, $startMonth, $months) {
            $rangeStart = $startMonth->copy();
            $rangeEnd = $startMonth->copy()->addMonths($months)->subDay();
            $todayStr = Carbon::today(self::TZ)->toDateString();

            $bookedDates = BookingNight::query()
                ->where('villa_id', $villa->id)
                ->whereBetween('tanggal', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
                ->pluck('tanggal')
                ->map(fn ($d) => $d instanceof Carbon ? $d->toDateString() : (string) $d)
                ->flip();

            $blocks = DateBlock::query()
                ->where('villa_id', $villa->id)
                ->whereDate('tanggal_mulai', '<=', $rangeEnd->toDateString())
                ->whereDate('tanggal_selesai', '>=', $rangeStart->toDateString())
                ->get();

            $overrides = $villa->priceOverrides()
                ->whereDate('tanggal_mulai', '<=', $rangeEnd->toDateString())
                ->whereDate('tanggal_selesai', '>=', $rangeStart->toDateString())
                ->get();

            $result = [];

            for ($i = 0; $i < $months; $i++) {
                $mStart = $startMonth->copy()->addMonths($i);
                $mEnd = $mStart->copy()->endOfMonth();
                $days = [];

                foreach (CarbonPeriod::create($mStart, $mEnd) as $date) {
                    $dateStr = $date->toDateString();
                    $price = $this->pricing->priceForDate($villa, $date, $overrides);
                    $minNights = $this->pricing->effectiveMinNights($villa, $date, $overrides);

                    $reason = null;
                    if ($dateStr < $todayStr) {
                        $reason = 'past';
                    } elseif ($bookedDates->has($dateStr)) {
                        $reason = 'booked';
                    } elseif ($this->isDateInBlocks($dateStr, $blocks)) {
                        $reason = 'blocked';
                    }

                    $days[] = [
                        'date' => $dateStr,
                        'day' => (int) $date->day,
                        'price' => $price,
                        'price_short' => $this->pricing->formatShortPrice($price),
                        'min_malam' => $minNights,
                        'is_available' => $reason === null,
                        'reason' => $reason,
                    ];
                }

                $result[] = [
                    'month_key' => $mStart->format('Y-m'),
                    'label' => $mStart->translatedFormat('F Y'),
                    'leading_blanks' => $mStart->dayOfWeekIso - 1, // Sen=1 -> 0, Min=7 -> 6
                    'days' => $days,
                ];
            }

            return $result;
        });
    }

    /**
     * Cek apakah seluruh malam [checkin, checkout) kosong & tidak terblokir.
     */
    public function isRangeAvailable(
        Villa $villa,
        Carbon $checkin,
        Carbon $checkout,
        ?int $ignoreBookingId = null,
        bool $allowPastDates = false,
    ): bool {
        $start = $checkin->copy()->timezone(self::TZ)->startOfDay();
        $end = $checkout->copy()->timezone(self::TZ)->startOfDay();

        if ($end->lessThanOrEqualTo($start)) {
            return false;
        }

        if (! $allowPastDates && $start->lessThan(Carbon::today(self::TZ))) {
            return false;
        }

        $lastNight = $end->copy()->subDay()->toDateString();
        $startStr = $start->toDateString();

        $nightsConflict = BookingNight::query()
            ->where('villa_id', $villa->id)
            ->when($ignoreBookingId !== null, fn ($q) => $q->where('booking_id', '!=', $ignoreBookingId))
            ->whereBetween('tanggal', [$startStr, $lastNight])
            ->exists();

        if ($nightsConflict) {
            return false;
        }

        $blocksConflict = DateBlock::query()
            ->where('villa_id', $villa->id)
            ->whereDate('tanggal_mulai', '<=', $lastNight)
            ->whereDate('tanggal_selesai', '>=', $startStr)
            ->exists();

        return ! $blocksConflict;
    }

    /**
     * Daftar alasan ketidaktersediaan untuk katalog berfilter tanggal.
     *
     * @return array{available:bool, reason:string|null}
     */
    public function evaluateCatalogRange(Villa $villa, Carbon $checkin, Carbon $checkout): array
    {
        $start = $checkin->copy()->timezone(self::TZ)->startOfDay();
        $end = $checkout->copy()->timezone(self::TZ)->startOfDay();
        $nights = (int) $start->diffInDays($end, false);

        if ($nights < 1 || $start->lessThan(Carbon::today(self::TZ))) {
            return ['available' => false, 'reason' => 'Tanggal tidak valid'];
        }

        if (! $this->isRangeAvailable($villa, $start, $end)) {
            return ['available' => false, 'reason' => 'Tidak tersedia pada tanggal ini'];
        }

        $minMalam = $this->pricing->effectiveMinNights($villa, $start);
        if ($nights < $minMalam) {
            return ['available' => false, 'reason' => "Min. {$minMalam} malam untuk periode ini"];
        }

        return ['available' => true, 'reason' => null];
    }

    private function isDateInBlocks(string $dateStr, Collection $blocks): bool
    {
        return $blocks->contains(function (DateBlock $block) use ($dateStr) {
            return $block->tanggal_mulai->toDateString() <= $dateStr
                && $block->tanggal_selesai->toDateString() >= $dateStr;
        });
    }
}
