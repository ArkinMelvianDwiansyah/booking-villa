<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\QuoteRequest;
use App\Models\Villa;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class QuoteController extends Controller
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly AvailabilityService $availability,
    ) {
    }

    public function store(QuoteRequest $request): JsonResponse
    {
        $villa = Villa::query()->aktif()->where('slug', $request->string('villa_slug')->toString())->firstOrFail();

        $checkin = Carbon::createFromFormat('Y-m-d', $request->string('checkin_date')->toString(), PricingService::TZ)->startOfDay();
        $checkout = Carbon::createFromFormat('Y-m-d', $request->string('checkout_date')->toString(), PricingService::TZ)->startOfDay();
        $tamu = (int) $request->input('jumlah_tamu', 2);

        if ($checkin->lessThan($this->pricing->todayWib())) {
            return response()->json(['message' => 'Tanggal check-in tidak boleh di masa lalu.'], 422);
        }

        if (! $this->availability->isRangeAvailable($villa, $checkin, $checkout)) {
            return response()->json(['message' => 'Rentang tanggal melewati tanggal yang sudah terisi atau diblokir.'], 422);
        }

        $quote = $this->pricing->calculateQuote($villa, $checkin, $checkout);

        if ($quote['malam'] < $quote['min_malam']) {
            return response()->json([
                'message' => "Minimal menginap {$quote['min_malam']} malam untuk tanggal check-in ini.",
                'min_malam' => $quote['min_malam'],
            ], 422);
        }

        $overCapacity = $tamu > $villa->kapasitas_tamu;

        return response()->json([
            ...$quote,
            'kapasitas_tamu' => $villa->kapasitas_tamu,
            'over_capacity' => $overCapacity,
            'capacity_warning' => $overCapacity
                ? "Jumlah tamu melebihi kapasitas standar ({$villa->kapasitas_tamu} orang). Potensi biaya tambahan dapat dinegosiasikan melalui WhatsApp."
                : null,
        ]);
    }
}
