<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\Villa;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use App\Services\WhatsAppTemplateService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Throwable;

class VillaController extends Controller
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly AvailabilityService $availability,
        private readonly WhatsAppTemplateService $wa,
    ) {
    }

    public function index(Request $request): View
    {
        $checkinStr = trim((string) $request->query('checkin', ''));
        $checkoutStr = trim((string) $request->query('checkout', ''));
        $tamu = $request->filled('tamu') ? max(1, (int) $request->query('tamu')) : null;
        $maxHarga = $request->filled('max_harga') ? max(0, (int) $request->query('max_harga')) : null;
        $selectedAmenities = array_filter(array_map('intval', (array) $request->query('amenities', [])));
        $sort = (string) $request->query('sort', 'urutan');

        $checkin = null;
        $checkout = null;
        $dateError = null;
        $hasValidDateRange = false;

        if ($checkinStr !== '' || $checkoutStr !== '') {
            try {
                if ($checkinStr === '' || $checkoutStr === '') {
                    $dateError = 'Isi tanggal check-in dan check-out sekaligus.';
                } else {
                    $checkin = Carbon::createFromFormat('Y-m-d', $checkinStr, PricingService::TZ)->startOfDay();
                    $checkout = Carbon::createFromFormat('Y-m-d', $checkoutStr, PricingService::TZ)->startOfDay();
                    if ($checkout->lessThanOrEqualTo($checkin)) {
                        $dateError = 'Tanggal check-out harus setelah check-in.';
                    } elseif ($checkin->lessThan($this->pricing->todayWib())) {
                        $dateError = 'Tanggal check-in tidak boleh di masa lalu.';
                    } else {
                        $hasValidDateRange = true;
                    }
                }
            } catch (Throwable) {
                $dateError = 'Format tanggal tidak valid.';
            }
        }

        $query = Villa::query()
            ->aktif()
            ->with(['coverPhoto', 'amenities', 'priceOverrides'])
            ->withCount('publishedReviews')
            ->withAvg('publishedReviews', 'rating');

        if ($selectedAmenities !== []) {
            foreach ($selectedAmenities as $amenityId) {
                $query->whereHas('amenities', fn ($q) => $q->where('amenities.id', $amenityId));
            }
        }

        if ($maxHarga !== null && $maxHarga > 0) {
            $query->where(function ($q) use ($maxHarga) {
                $q->where('harga_weekday', '<=', $maxHarga)
                    ->orWhere('harga_weekend', '<=', $maxHarga);
            });
        }

        $villas = $query->orderBy('urutan')->get();

        // Filter kapasitas bila diisi (catatan: di detail tidak diblok, di pencarian katalog menampilkan yang sesuai kapasitas dulu jika difilter)
        if ($tamu !== null) {
            $villas = $villas->filter(fn (Villa $v) => $v->kapasitas_tamu >= $tamu)->values();
        }

        foreach ($villas as $villa) {
            if ($hasValidDateRange && $checkin && $checkout) {
                $eval = $this->availability->evaluateCatalogRange($villa, $checkin, $checkout);
                $quote = $this->pricing->calculateQuote($villa, $checkin, $checkout);

                $villa->setAttribute('is_available_for_range', $eval['available']);
                $villa->setAttribute('unavailable_reason', $eval['reason']);
                $villa->setAttribute('range_subtotal', $quote['subtotal']);
                $villa->setAttribute('range_nights', $quote['malam']);
                $villa->setAttribute('display_price', $quote['subtotal']);
            } else {
                $villa->setAttribute('is_available_for_range', true);
                $villa->setAttribute('unavailable_reason', null);
                $villa->setAttribute('display_price', $villa->startingPrice());
            }
        }

        // Urutkan sesuai pilihan, namun tetap dahulukan villa yang tersedia bila filter tanggal aktif
        $villas = $villas->sort(function (Villa $a, Villa $b) use ($sort, $hasValidDateRange) {
            if ($hasValidDateRange && $a->is_available_for_range !== $b->is_available_for_range) {
                return $a->is_available_for_range ? -1 : 1;
            }

            return match ($sort) {
                'harga_asc' => $a->display_price <=> $b->display_price,
                'harga_desc' => $b->display_price <=> $a->display_price,
                'terbaru' => $b->id <=> $a->id,
                default => $a->urutan <=> $b->urutan,
            };
        })->values();

        $totalCount = $villas->count();
        $availableCount = $villas->where('is_available_for_range', true)->count();
        $catalogStats = [
            'total_count' => $totalCount,
            'min_price' => $totalCount > 0 ? (int) $villas->min(fn (Villa $v) => $v->startingPrice()) : 650000,
            'min_cap' => $totalCount > 0 ? (int) $villas->min('kapasitas_tamu') : 4,
            'max_cap' => $totalCount > 0 ? (int) $villas->max('kapasitas_tamu') : 12,
            'range_nights' => ($hasValidDateRange && $villas->first()) ? $villas->first()->getAttribute('range_nights') : null,
        ];

        $perPage = 6;
        $currentPage = max(1, (int) $request->query('page', 1));
        $pageItems = $villas->forPage($currentPage, $perPage)->values();

        $paginatedVillas = (new LengthAwarePaginator(
            items: $pageItems,
            total: $totalCount,
            perPage: $perPage,
            currentPage: $currentPage,
            options: [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        ))->withQueryString();

        return view('public.villas.index', [
            'villas' => $paginatedVillas,
            'catalogStats' => $catalogStats,
            'amenities' => Amenity::query()->orderBy('urutan')->get(),
            'filters' => [
                'checkin' => $checkinStr,
                'checkout' => $checkoutStr,
                'tamu' => $tamu,
                'max_harga' => $maxHarga,
                'amenities' => $selectedAmenities,
                'sort' => $sort,
            ],
            'hasValidDateRange' => $hasValidDateRange,
            'dateError' => $dateError,
            'availableCount' => $availableCount,
            'minDate' => $this->pricing->todayWib()->toDateString(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $villa = Villa::query()
            ->aktif()
            ->where('slug', $slug)
            ->with(['photos', 'amenities', 'publishedReviews', 'priceOverrides'])
            ->firstOrFail();

        $today = $this->pricing->todayWib();
        $priceToday = $this->pricing->priceToday($villa, $villa->priceOverrides);
        $initialCalendar = $this->availability->getCalendarMonths($villa, $today->copy()->startOfMonth(), 2);

        $avgRating = $villa->publishedReviews->count() > 0
            ? round((float) $villa->publishedReviews->avg('rating'), 1)
            : null;

        $mapsEmbedUrl = null;
        $mapsOpenUrl = null;
        if ($villa->latitude && $villa->longitude) {
            $coords = "{$villa->latitude},{$villa->longitude}";
            $mapsEmbedUrl = "https://maps.google.com/maps?q={$coords}&z=15&output=embed";
            $mapsOpenUrl = "https://www.google.com/maps/search/?api=1&query={$coords}";
        } elseif ($villa->alamat || $villa->plus_code) {
            $q = urlencode(trim(($villa->plus_code ? $villa->plus_code.' ' : '').($villa->alamat ?? $villa->nama)));
            $mapsEmbedUrl = "https://maps.google.com/maps?q={$q}&z=15&output=embed";
            $mapsOpenUrl = "https://www.google.com/maps/search/?api=1&query={$q}";
        }

        return view('public.villas.show', [
            'villa' => $villa,
            'priceToday' => $priceToday,
            'initialCalendar' => $initialCalendar,
            'avgRating' => $avgRating,
            'mapsEmbedUrl' => $mapsEmbedUrl,
            'mapsOpenUrl' => $mapsOpenUrl,
            'generalWaUrl' => $this->wa->buildGeneralInquiryUrl($villa),
            'prefillCheckin' => (string) $request->query('checkin', ''),
            'prefillCheckout' => (string) $request->query('checkout', ''),
            'prefillTamu' => max(1, (int) $request->query('tamu', 2)),
            'minDate' => $today->toDateString(),
        ]);
    }
}
