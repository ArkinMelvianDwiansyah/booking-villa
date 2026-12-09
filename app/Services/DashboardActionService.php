<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\VillaStatus;
use App\Models\ActivityLog;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\BookingNight;
use App\Models\Guest;
use App\Models\GuestDocument;
use App\Models\Payment;
use App\Models\Villa;
use App\Models\VillaPhoto;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardActionService
{
    public function getActionSummary(): array
    {
        $today = Carbon::today(PricingService::TZ);
        $todayStr = $today->toDateString();
        $tomorrowStr = $today->copy()->addDay()->toDateString();
        $sevenDaysAgo = now(PricingService::TZ)->subDays(7);

        // 1. Draft baru aktif (<= 7 hari) belum ditindaklanjuti
        $freshDrafts = Booking::query()
            ->with(['villa:id,nama', 'guest:id,nama,wa_number'])
            ->where('status', BookingStatus::Draft)
            ->where('created_at', '>=', $sevenDaysAgo)
            ->latest('id')
            ->get();

        // 2. Menunggu pembayaran yang melewati batas DP atau berpotensi tumpang tindih
        $waitingBookings = Booking::query()
            ->with(['villa:id,nama', 'guest:id,nama,wa_number'])
            ->where('status', BookingStatus::MenungguPembayaran)
            ->orderBy('batas_dp_at')
            ->get();

        $overdueDp = $waitingBookings->filter(fn (Booking $b) => $b->batas_dp_at && $b->batas_dp_at->isPast());
        $overlappingWaiting = $this->findOverlappingWaiting($waitingBookings);

        // 3. Terkonfirmasi mendekati/melewati H-7 pelunasan dan belum lunas
        $unpaidNearDeadline = Booking::query()
            ->with(['villa:id,nama', 'guest:id,nama,wa_number', 'payments:id,booking_id,jenis,nominal'])
            ->where('status', BookingStatus::Terkonfirmasi)
            ->whereIn('status_pembayaran', [PaymentStatus::Belum->value, PaymentStatus::Dp->value])
            ->whereNotNull('batas_pelunasan_at')
            ->whereDate('batas_pelunasan_at', '<=', $todayStr)
            ->orderBy('batas_pelunasan_at')
            ->get();

        // 4. Check-in hari ini / besok (H-1) tanpa foto KTP
        $missingKtpCheckins = Booking::query()
            ->with(['villa:id,nama', 'guest:id,nama,wa_number'])
            ->whereIn('status', [BookingStatus::Terkonfirmasi->value, BookingStatus::CheckIn->value])
            ->whereBetween('checkin_date', [$todayStr, $tomorrowStr])
            ->where(function ($q) {
                $q->whereNull('guest_id')
                    ->orWhereDoesntHave('guest.ktpDocuments');
            })
            ->orderBy('checkin_date')
            ->get();

        $totalActionCount = $freshDrafts->count()
            + $overdueDp->count()
            + $overlappingWaiting->count()
            + $unpaidNearDeadline->count()
            + $missingKtpCheckins->count();

        return [
            'fresh_drafts' => $freshDrafts,
            'overdue_dp' => $overdueDp->values(),
            'overlapping_waiting' => $overlappingWaiting->values(),
            'unpaid_near_deadline' => $unpaidNearDeadline,
            'missing_ktp_checkins' => $missingKtpCheckins,
            'total_action_count' => $totalActionCount,
        ];
    }

    public function getSummaryMetrics(): array
    {
        $today = Carbon::today(PricingService::TZ);
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();

        $statusCounts = Booking::query()
            ->selectRaw('status, COUNT(*) as total_count')
            ->groupBy('status')
            ->pluck('total_count', 'status')
            ->all();

        $waitingCount = (int) ($statusCounts[BookingStatus::MenungguPembayaran->value] ?? 0);
        $draftCount = (int) ($statusCounts[BookingStatus::Draft->value] ?? 0);
        $confirmedCount = (int) ($statusCounts[BookingStatus::Terkonfirmasi->value] ?? 0);
        $checkinCount = (int) ($statusCounts[BookingStatus::CheckIn->value] ?? 0);
        $completedCount = (int) ($statusCounts[BookingStatus::Selesai->value] ?? 0);
        $cancelledCount = (int) ($statusCounts[BookingStatus::Dibatalkan->value] ?? 0);
        $totalBookings = array_sum(array_map('intval', $statusCounts));

        $checkinsTodayCount = Booking::query()
            ->whereIn('status', [BookingStatus::Terkonfirmasi->value, BookingStatus::CheckIn->value])
            ->whereDate('checkin_date', $today->toDateString())
            ->count();

        $checkinsWeekCount = Booking::query()
            ->whereIn('status', [BookingStatus::Terkonfirmasi->value, BookingStatus::CheckIn->value])
            ->whereBetween('checkin_date', [$today->toDateString(), $today->copy()->addDays(6)->toDateString()])
            ->count();

        $activeVillaCount = Villa::query()->where('status', VillaStatus::Aktif)->count();
        $totalVillaCount = Villa::query()->count();
        $totalPhotos = VillaPhoto::query()->count();
        $totalAmenities = Amenity::query()->count();

        $daysInMonth = $monthStart->daysInMonth;
        $capacityNightsMonth = $activeVillaCount * $daysInMonth;
        $occupiedNights = BookingNight::query()
            ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->count();

        $occupancyPercent = $capacityNightsMonth > 0
            ? round(($occupiedNights / $capacityNightsMonth) * 100, 1)
            : 0.0;

        $revenueStatuses = [
            BookingStatus::Terkonfirmasi->value,
            BookingStatus::CheckIn->value,
            BookingStatus::Selesai->value,
        ];

        // Omzet sewa bulan berjalan (termasuk extra bed & biaya admin, TIDAK termasuk deposit kerusakan)
        $monthlyRevenue = (int) Booking::query()
            ->whereIn('status', $revenueStatuses)
            ->whereBetween('checkin_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('total');

        $totalConfirmedRevenue = (int) Booking::query()
            ->whereIn('status', $revenueStatuses)
            ->sum('total');

        $paidIn = (int) Payment::query()
            ->whereIn('jenis', [PaymentType::Dp->value, PaymentType::Pelunasan->value])
            ->sum('nominal');

        $refundOut = (int) Payment::query()
            ->where('jenis', PaymentType::Refund->value)
            ->sum('nominal');

        $totalPaymentsReceived = max(0, $paidIn - $refundOut);

        $totalGuests = Guest::query()->count();
        $guestsWithKtp = Guest::query()->whereHas('ktpDocuments')->count();
        $totalKtpDocs = GuestDocument::query()->where('jenis', 'ktp')->count();
        $followupCount = ActivityLog::query()->where('aksi', 'followup_wa_client')->count();

        return [
            'waiting_count' => $waitingCount,
            'draft_count' => $draftCount,
            'confirmed_count' => $confirmedCount,
            'checkin_count' => $checkinCount,
            'completed_count' => $completedCount,
            'cancelled_count' => $cancelledCount,
            'total_bookings' => $totalBookings,
            'checkins_today' => $checkinsTodayCount,
            'checkins_week' => $checkinsWeekCount,
            'occupancy_percent' => $occupancyPercent,
            'occupied_nights_month' => $occupiedNights,
            'capacity_nights_month' => $capacityNightsMonth,
            'monthly_revenue' => $monthlyRevenue,
            'total_confirmed_revenue' => $totalConfirmedRevenue,
            'total_payments_received' => $totalPaymentsReceived,
            'active_villas' => $activeVillaCount,
            'total_villas' => $totalVillaCount,
            'total_photos' => $totalPhotos,
            'total_amenities' => $totalAmenities,
            'total_guests' => $totalGuests,
            'guests_with_ktp' => $guestsWithKtp,
            'total_ktp_docs' => $totalKtpDocs,
            'followup_count' => $followupCount,
        ];
    }

    /**
     * Ringkasan performa booking & omzet per unit villa untuk panel dashboard.
     *
     * @return Collection<int, array{id: int, nama: string, status: string, bookings_count: int, nights_count: int, revenue: int, photos_count: int}>
     */
    public function getVillaPerformance(): Collection
    {
        $revenueStatuses = [
            BookingStatus::Terkonfirmasi->value,
            BookingStatus::CheckIn->value,
            BookingStatus::Selesai->value,
        ];

        $statsByVilla = Booking::query()
            ->selectRaw('villa_id, COUNT(*) as bookings_count, COALESCE(SUM(malam), 0) as nights_count, COALESCE(SUM(total), 0) as revenue')
            ->whereIn('status', $revenueStatuses)
            ->groupBy('villa_id')
            ->get()
            ->keyBy('villa_id');

        return Villa::query()
            ->withCount('photos')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'nama', 'status'])
            ->map(function (Villa $villa) use ($statsByVilla): array {
                $row = $statsByVilla->get($villa->id);

                return [
                    'id' => $villa->id,
                    'nama' => $villa->nama,
                    'status' => $villa->status->value,
                    'bookings_count' => (int) ($row->bookings_count ?? 0),
                    'nights_count' => (int) ($row->nights_count ?? 0),
                    'revenue' => (int) ($row->revenue ?? 0),
                    'photos_count' => (int) $villa->photos_count,
                ];
            })
            ->sortByDesc('revenue')
            ->values();
    }

    /**
     * @param  Collection<int, Booking>  $waitingBookings
     * @return Collection<int, Booking>
     */
    private function findOverlappingWaiting(Collection $waitingBookings): Collection
    {
        return $waitingBookings->filter(function (Booking $current) use ($waitingBookings) {
            return $waitingBookings->contains(function (Booking $other) use ($current) {
                if ($other->id === $current->id || $other->villa_id !== $current->villa_id) {
                    return false;
                }

                return $current->checkin_date->lt($other->checkout_date)
                    && $other->checkin_date->lt($current->checkout_date);
            });
        });
    }
}
