<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\GuestDocument;
use App\Models\Setting;
use App\Models\User;
use App\Models\Villa;
use App\Policies\BookingPolicy;
use App\Policies\GuestDocumentPolicy;
use App\Policies\SettingPolicy;
use App\Policies\UserPolicy;
use App\Policies\VillaPolicy;
use App\Services\DashboardActionService;
use App\Services\WhatsAppTemplateService;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    /**
     * Memuat payload situs publik sekali per HTTP Request agar tidak dieksekusi berulang di child + layout view.
     *
     * @return array<string, mixed>
     */
    private function resolvePublicSitePayload(): array
    {
        $request = request();
        if ($request->attributes->has('public.site_payload')) {
            return $request->attributes->get('public.site_payload');
        }

        try {
            $darkPath = trim((string) Setting::getValue('site_logo_dark_path', ''));
            $lightPath = trim((string) Setting::getValue('site_logo_light_path', ''));
            $faviconPath = trim((string) Setting::getValue('site_favicon_path', ''));

            $payload = [
                'name' => (string) Setting::getValue('site_name', 'Villa Dieng Pilihan'),
                'tagline' => (string) Setting::getValue('site_tagline', 'Sewa Villa Utuh Nyaman & Hangat di Dataran Tinggi Dieng'),
                'address' => (string) Setting::getValue('site_address', 'Kawasan Wisata Dataran Tinggi Dieng'),
                'latitude' => trim((string) Setting::getValue('site_latitude', '')),
                'longitude' => trim((string) Setting::getValue('site_longitude', '')),
                'logo_path' => Setting::getValue('site_logo_path'),
                'logo_dark_url' => $darkPath !== '' ? asset('storage/'.ltrim($darkPath, '/')) : asset('images/brand/logo-villa-dieng-dark.webp'),
                'logo_light_url' => $lightPath !== '' ? asset('storage/'.ltrim($lightPath, '/')) : asset('images/brand/logo-villa-dieng-light.webp'),
                'favicon_url' => $faviconPath !== '' ? asset('storage/'.ltrim($faviconPath, '/')) : asset('favicon.png'),
                'instagram_url' => (string) Setting::getValue('instagram_url', ''),
                'facebook_url' => (string) Setting::getValue('facebook_url', ''),
                'x_url' => (string) Setting::getValue('x_url', ''),
                'tiktok_url' => (string) Setting::getValue('tiktok_url', ''),
                'youtube_url' => (string) Setting::getValue('youtube_url', ''),
                'meta_pixel_id' => trim((string) Setting::getValue('meta_pixel_id', '')),
                'ga4_id' => trim((string) Setting::getValue('ga4_measurement_id', '')),
                'wa_url' => app(WhatsAppTemplateService::class)->buildGeneralInquiryUrl(),
            ];
        } catch (\Throwable) {
            $payload = [
                'name' => 'Villa Dieng Pilihan',
                'tagline' => 'Sewa Villa Utuh Nyaman & Hangat di Dataran Tinggi Dieng',
                'address' => 'Kawasan Wisata Dataran Tinggi Dieng',
                'latitude' => '',
                'longitude' => '',
                'logo_path' => null,
                'logo_dark_url' => asset('images/brand/logo-villa-dieng-dark.webp'),
                'logo_light_url' => asset('images/brand/logo-villa-dieng-light.webp'),
                'favicon_url' => asset('favicon.png'),
                'instagram_url' => '',
                'facebook_url' => '',
                'x_url' => '',
                'tiktok_url' => '',
                'youtube_url' => '',
                'meta_pixel_id' => '',
                'ga4_id' => '',
                'wa_url' => '#',
            ];
        }

        $request->attributes->set('public.site_payload', $payload);

        return $payload;
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::policy(Villa::class, VillaPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(GuestDocument::class, GuestDocumentPolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        RateLimiter::for('public-calendar', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('public-quote', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('public-drafts', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(5)->by(
            strtolower((string) $request->input('email', '')).'|'.$request->ip()
        ));

        View::composer(['layouts.public', 'layouts.admin', 'components.brand-logo', 'public.pages.*', 'public.home', 'public.villas.*', 'admin.auth.*', 'errors::*'], function ($view) {
            $view->with('site', $this->resolvePublicSitePayload());
        });

        View::composer('layouts.admin', function ($view) {
            $site = $this->resolvePublicSitePayload();
            try {
                $actionSummary = app(DashboardActionService::class)->getActionSummary();
                $view->with('adminActionBadge', (int) ($actionSummary['total_action_count'] ?? 0));
                $view->with('siteBrandName', (string) ($site['name'] ?? 'Villa Dieng Pilihan'));
                $view->with('siteFaviconUrl', (string) ($site['favicon_url'] ?? asset('favicon.png')));
            } catch (\Throwable) {
                $view->with('adminActionBadge', 0);
                $view->with('siteBrandName', 'Villa Dieng Pilihan');
                $view->with('siteFaviconUrl', asset('favicon.png'));
            }
        });
    }
}
