<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Security headers for every response.
 *
 * Public pages get a strict Content-Security-Policy (no inline scripts or styles,
 * everything self-hosted). The admin panel (Filament/Livewire/Alpine) needs
 * 'unsafe-inline'/'unsafe-eval' for its own scripts, but is still locked to 'self'.
 */
class SecurityHeaders
{
    private const VIDEO_FRAMES = 'https://www.youtube-nocookie.com https://player.vimeo.com';

    private const TURNSTILE = 'https://challenges.cloudflare.com';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;
        $headers->remove('X-Powered-By');
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        $isAdmin = $this->isAdminRequest($request);

        $headers->set('Content-Security-Policy', $isAdmin ? $this->adminPolicy() : $this->publicPolicy());
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($isAdmin || $this->hideFromSearch()) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($isAdmin) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function isAdminRequest(Request $request): bool
    {
        $path = trim((string) config('kdsu.admin_path'), '/');

        return $request->is($path, $path.'/*', 'livewire*', 'filament*');
    }

    private function publicPolicy(): string
    {
        $turnstile = $this->turnstileEnabled() ? ' '.self::TURNSTILE : '';
        // Laravel's local debug error page uses inline styles; never in production.
        $style = config('app.debug') ? "'self' 'unsafe-inline'" : "'self'";

        return implode('; ', array_filter([
            "default-src 'self'",
            "script-src 'self'".$turnstile,
            'style-src '.$style,
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'".$turnstile,
            "frame-src 'self' ".self::VIDEO_FRAMES.$turnstile,
            "form-action 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            app()->isProduction() ? 'upgrade-insecure-requests' : null,
        ]));
    }

    private function adminPolicy(): string
    {
        return implode('; ', array_filter([
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-src 'self' ".self::VIDEO_FRAMES,
            "worker-src 'self' blob:",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            app()->isProduction() ? 'upgrade-insecure-requests' : null,
        ]));
    }

    private function turnstileEnabled(): bool
    {
        try {
            return (bool) Setting::get('turnstile_enabled');
        } catch (Throwable) {
            return false;
        }
    }

    private function hideFromSearch(): bool
    {
        try {
            return (bool) Setting::get('hide_from_search', true);
        } catch (Throwable) {
            return true;
        }
    }
}
