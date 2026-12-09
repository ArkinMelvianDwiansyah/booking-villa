<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Villa;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CalendarController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability)
    {
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $villa = Villa::query()->aktif()->where('slug', $slug)->firstOrFail();

        $fromParam = (string) $request->query('from', '');
        $months = max(1, min(3, (int) $request->query('months', 2)));

        try {
            $from = $fromParam !== ''
                ? Carbon::createFromFormat('Y-m-d', substr($fromParam, 0, 7).'-01', PricingService::TZ)->startOfMonth()
                : Carbon::today(PricingService::TZ)->startOfMonth();
        } catch (Throwable) {
            return response()->json(['message' => 'Format parameter bulan tidak valid.'], 422);
        }

        $maxMonth = Carbon::today(PricingService::TZ)->startOfMonth()->addMonths(12);
        if ($from->greaterThan($maxMonth)) {
            return response()->json(['message' => 'Kalender hanya tersedia hingga 12 bulan ke depan.'], 422);
        }

        return response()->json([
            'villa_id' => $villa->id,
            'months' => $this->availability->getCalendarMonths($villa, $from, $months),
        ]);
    }
}
