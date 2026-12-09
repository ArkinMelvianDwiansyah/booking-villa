<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        $isAdmin = $request->is('admin') || $request->is('admin/*');
        $response->headers->set(
            'Permissions-Policy',
            $isAdmin
                ? 'geolocation=(), microphone=(), camera=(self)'
                : 'geolocation=(), microphone=(), camera=()'
        );

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // CSP ketat diterapkan di produksi agar tidak mengganggu Vite HMR dev server lokal.
        if (app()->isProduction()) {
            $csp = implode('; ', [
                "default-src 'self'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
                "object-src 'none'",
                "img-src 'self' data: blob: https://www.facebook.com https://www.google-analytics.com https://maps.gstatic.com https://*.googleapis.com https://*.tile.openstreetmap.org",
                "font-src 'self' data:",
                "style-src 'self' 'unsafe-inline'",
                // Alpine.js 3 standar membutuhkan 'unsafe-eval' untuk ekspresi Blade.
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://connect.facebook.net https://www.googletagmanager.com",
                "connect-src 'self' https://www.facebook.com https://www.google-analytics.com https://region1.google-analytics.com https://nominatim.openstreetmap.org",
                "frame-src 'self' https://www.google.com https://maps.google.com",
            ]);

            $response->headers->set('Content-Security-Policy', $csp);
        }

        return $response;
    }
}
