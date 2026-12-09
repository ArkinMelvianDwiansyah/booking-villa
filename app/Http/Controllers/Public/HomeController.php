<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Villa;
use App\Models\VillaReview;
use App\Services\PricingService;
use App\Services\WhatsAppTemplateService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly WhatsAppTemplateService $wa,
    ) {
    }

    public function index(): View
    {
        $featuredVillas = Villa::query()
            ->aktif()
            ->where('is_featured', true)
            ->with(['coverPhoto', 'amenities', 'priceOverrides'])
            ->withCount('publishedReviews')
            ->withAvg('publishedReviews', 'rating')
            ->orderBy('urutan')
            ->limit(6)
            ->get();

        if ($featuredVillas->isEmpty()) {
            $featuredVillas = Villa::query()
                ->aktif()
                ->with(['coverPhoto', 'amenities', 'priceOverrides'])
                ->withCount('publishedReviews')
                ->withAvg('publishedReviews', 'rating')
                ->orderBy('urutan')
                ->limit(6)
                ->get();
        }

        $today = $this->pricing->todayWib();
        foreach ($featuredVillas as $villa) {
            $villa->setAttribute('display_price', $villa->startingPrice());
            $villa->setAttribute('today_price', $this->pricing->priceToday($villa, $villa->priceOverrides));
        }

        $reviews = VillaReview::query()
            ->featured()
            ->with('villa:id,nama,slug')
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('public.home', [
            'featuredVillas' => $featuredVillas,
            'reviews' => $reviews,
            'minDate' => $today->toDateString(),
            'generalWaUrl' => $this->wa->buildGeneralInquiryUrl(),
        ]);
    }
}
