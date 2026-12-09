<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Villa;
use App\Services\WhatsAppTemplateService;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private readonly WhatsAppTemplateService $wa)
    {
    }

    public function about(): View
    {
        $villas = Villa::query()
            ->aktif()
            ->with('coverPhoto')
            ->orderBy('urutan')
            ->limit(3)
            ->get();

        return view('public.pages.about', [
            'generalWaUrl' => $this->wa->buildGeneralInquiryUrl(),
            'villas' => $villas,
            'activeVillaCount' => Villa::query()->aktif()->count(),
        ]);
    }

    public function contact(): View
    {
        $address = (string) Setting::getValue('site_address', 'Kawasan Wisata Dieng, Jawa Tengah');
        $mapsOpenUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode($address);
        $mapsEmbedUrl = 'https://www.google.com/maps?q='.urlencode($address).'&output=embed';
        $waPhone = $this->wa->normalizeWaNumber((string) Setting::getValue('wa_global', '6289680551957')) ?: '6289680551957';

        return view('public.pages.contact', [
            'generalWaUrl' => $this->wa->buildGeneralInquiryUrl(),
            'mapsOpenUrl' => $mapsOpenUrl,
            'mapsEmbedUrl' => $mapsEmbedUrl,
            'waPhone' => $waPhone,
        ]);
    }

    public function policy(): View
    {
        $bookingMd = (string) Setting::getValue('kebijakan_booking_md', '');
        $privacyMd = (string) Setting::getValue('kebijakan_privasi_md', '');

        $markdownOptions = [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ];

        return view('public.pages.policy', [
            'bookingHtml' => Str::markdown($bookingMd, $markdownOptions),
            'privacyHtml' => Str::markdown($privacyMd, $markdownOptions),
            'generalWaUrl' => $this->wa->buildGeneralInquiryUrl(),
        ]);
    }
}
