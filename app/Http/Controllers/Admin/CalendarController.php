<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingNight;
use App\Models\DateBlock;
use App\Models\PriceOverride;
use App\Models\Villa;
use App\Services\PricingService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(private readonly PricingService $pricing)
    {
    }

    public function index(Request $request): View
    {
        $villas = Villa::query()->orderBy('urutan')->orderBy('nama')->get();
        $selectedVillaId = (int) $request->query('villa_id', $villas->first()?->id ?? 0);
        $selectedVilla = $villas->firstWhere('id', $selectedVillaId) ?? $villas->first();

        $monthParam = (string) $request->query('month', $this->pricing->todayWib()->format('Y-m'));
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $monthParam, PricingService::TZ)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = $this->pricing->todayWib()->startOfMonth();
        }
        $monthEnd = $monthStart->copy()->endOfMonth();

        $days = [];
        $allBlocks = collect();
        $allOverrides = collect();

        if ($selectedVilla) {
            $allOverrides = $selectedVilla->priceOverrides()
                ->orderBy('tanggal_mulai')
                ->get();

            $monthOverrides = $allOverrides->filter(
                fn (PriceOverride $o) => $o->tanggal_mulai->toDateString() <= $monthEnd->toDateString()
                    && $o->tanggal_selesai->toDateString() >= $monthStart->toDateString()
            );

            $lockedNights = BookingNight::query()
                ->with(['booking.guest'])
                ->where('villa_id', $selectedVilla->id)
                ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->get()
                ->keyBy(fn (BookingNight $n) => $n->tanggal->toDateString());

            $pendingBookings = Booking::query()
                ->with('guest')
                ->where('villa_id', $selectedVilla->id)
                ->whereIn('status', [BookingStatus::Draft->value, BookingStatus::MenungguPembayaran->value])
                ->whereDate('checkin_date', '<=', $monthEnd->toDateString())
                ->whereDate('checkout_date', '>', $monthStart->toDateString())
                ->get();

            $allBlocks = DateBlock::query()
                ->where('villa_id', $selectedVilla->id)
                ->orderBy('tanggal_mulai')
                ->get();

            $monthBlocks = $allBlocks->filter(
                fn (DateBlock $b) => $b->tanggal_mulai->toDateString() <= $monthEnd->toDateString()
                    && $b->tanggal_selesai->toDateString() >= $monthStart->toDateString()
            );

            foreach (CarbonPeriod::create($monthStart, $monthEnd) as $date) {
                $dateStr = $date->toDateString();
                $night = $lockedNights->get($dateStr);
                $block = $monthBlocks->first(fn (DateBlock $b) => $b->tanggal_mulai->toDateString() <= $dateStr && $b->tanggal_selesai->toDateString() >= $dateStr);
                $override = $monthOverrides->first(fn (PriceOverride $o) => $o->tanggal_mulai->toDateString() <= $dateStr && $o->tanggal_selesai->toDateString() >= $dateStr);
                $pending = $pendingBookings->filter(fn (Booking $b) => $b->checkin_date->toDateString() <= $dateStr && $b->checkout_date->toDateString() > $dateStr);

                $days[] = [
                    'date' => $dateStr,
                    'day' => $date->day,
                    'price' => $this->pricing->priceForDate($selectedVilla, $date, $monthOverrides),
                    'override' => $override,
                    'locked_night' => $night,
                    'block' => $block,
                    'pending_bookings' => $pending->values(),
                ];
            }
        }

        $todayStr = $this->pricing->todayWib()->toDateString();
        $defaultDate = ($todayStr >= $monthStart->toDateString() && $todayStr <= $monthEnd->toDateString())
            ? $todayStr
            : $monthStart->toDateString();

        return view('admin.calendar.index', [
            'villas' => $villas,
            'selectedVilla' => $selectedVilla,
            'monthStart' => $monthStart,
            'prevMonth' => $monthStart->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $monthStart->copy()->addMonth()->format('Y-m'),
            'leadingBlanks' => $monthStart->dayOfWeekIso - 1,
            'days' => $days,
            'allBlocks' => $allBlocks,
            'allOverrides' => $allOverrides,
            'defaultDate' => $defaultDate,
        ]);
    }
}
