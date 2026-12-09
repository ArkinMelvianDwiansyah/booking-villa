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
            $payload = [
                'name' => (string) Setting::getValue('site_name', 'Villa Dieng Pilihan'),
                'tagline' => (string) Setting::getValue('site_tagline', 'Sewa Villa Utuh Nyaman & Hangat di Dataran Tinggi Dieng'),
                'address' => (string) Setting::getValue('site_address', 'Kawasan Wisata Dataran Tinggi Dieng'),
                'logo_path' => Setting::getValue('site_logo_path'),
                'instagram_url' => (string) Setting::getValue('instagram_url', ''),
                'meta_pixel_id' => trim((string) Setting::getValue('meta_pixel_id', '')),
                'ga4_id' => trim((string) Setting::getValue('ga4_measurement_id', '')),
                'wa_url' => app(WhatsAppTemplateService::class)->buildGeneralInquiryUrl(),
            ];
        } catch (\Throwable) {
            $payload = [
                'name' => 'Villa Dieng Pilihan',
                'tagline' => 'Sewa Villa Utuh Nyaman & Hangat di Dataran Tinggi Dieng',
                'address' => 'Kawasan Wisata Dataran Tinggi Dieng',
                'logo_path' => null,
                'instagram_url' => '',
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

        View::composer(['layouts.public', 'public.pages.*', 'public.home', 'public.villas.*'], function ($view) {
            $view->with('site', $this->resolvePublicSitePayload());
        });

        View::composer('layouts.admin', function ($view) {
            try {
                $actionSummary = app(DashboardActionService::class)->getActionSummary();
                $view->with('adminActionBadge', (int) ($actionSummary['total_action_count'] ?? 0));
                $view->with('siteBrandName', (string) Setting::getValue('site_name', 'Villa Dieng Pilihan'));
            } catch (\Throwable) {
                $view->with('adminActionBadge', 0);
                $view->with('siteBrandName', 'Villa Dieng Pilihan');
            }
        });
    }
}
