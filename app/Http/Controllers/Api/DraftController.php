<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BookingConflictException;
use App\Exceptions\BookingRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDraftRequest;
use App\Models\Villa;
use App\Services\ActivityLogger;
use App\Services\BookingService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class DraftController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly ActivityLogger $logger,
    ) {
    }

    public function store(StoreDraftRequest $request): JsonResponse
    {
        $villa = Villa::query()
            ->aktif()
            ->where('slug', $request->string('villa_slug')->toString())
            ->firstOrFail();

        $checkin = Carbon::createFromFormat('Y-m-d', $request->string('checkin_date')->toString(), PricingService::TZ)->startOfDay();
        $checkout = Carbon::createFromFormat('Y-m-d', $request->string('checkout_date')->toString(), PricingService::TZ)->startOfDay();

        try {
            $result = $this->bookingService->createOrReuseDraft(
                villa: $villa,
                checkin: $checkin,
                checkout: $checkout,
                jumlahTamu: (int) $request->input('jumlah_tamu'),
                nama: $request->string('nama')->toString(),
                waRaw: $request->string('wa_number')->toString(),
                catatanTamu: $request->input('catatan'),
            );
        } catch (InvalidArgumentException|BookingRuleException|BookingConflictException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $booking = $result['booking'];

        if ($result['is_new']) {
            $this->logger->log(
                aksi: 'create_public_draft',
                entitas: 'booking',
                entitasId: $booking->id,
                after: [
                    'draft_token' => $booking->draft_token,
                    'villa' => $villa->nama,
                    'tamu' => $booking->displayGuestName(),
                    'checkin_date' => $booking->checkin_date->toDateString(),
                    'checkout_date' => $booking->checkout_date->toDateString(),
                    'total' => $booking->total,
                ],
                request: $request,
            );
        }

        return response()->json([
            'draft_token' => $booking->draft_token,
            'wa_url' => $result['wa_url'],
            'total' => $booking->total,
            'malam' => $booking->malam,
            'is_new' => $result['is_new'],
            'villa_name' => $villa->nama,
        ], $result['is_new'] ? 201 : 200);
    }
}
