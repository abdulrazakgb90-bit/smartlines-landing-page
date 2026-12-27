<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Response headers for every page Laravel serves.
 *
 * The Content-Security-Policy is the second line of defence behind the HTML sanitiser: even if
 * a script slipped into an article or a block, the browser would refuse to run it. Scripts need
 * the per-request nonce (also given to the Vite tags and the inline snippets in app.blade.php).
 * Styles keep 'unsafe-inline' because the server render and Vue write inline style attributes.
 *
 * Files under /build and /storage are served by the web server itself, so the same
 * headers (at least X-Content-Type-Options) belong in its configuration too.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Before the page renders, so the Vite tags and the inline snippets get the same nonce.
        Vite::useCspNonce();

        return self::apply($request, $next($request));
    }

    /**
     * Also used for error pages (404, 419, 500), which are rendered outside this middleware.
     * Safe to call twice: the nonce is made once per request.
     */
    public static function apply(Request $request, Response $response): Response
    {
        $nonce = Vite::cspNonce() ?? Vite::useCspNonce();

        $headers = [
            'Content-Security-Policy' => self::policy($nonce),
            'X-Content-Type-Options' => 'nosniff',
            // The visual editor shows the site inside an iframe on the same origin, so SAMEORIGIN, not DENY.
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }

    private static function policy(string $nonce): string
    {
        $analytics = 'https://www.googletagmanager.com https://*.google-analytics.com https://*.analytics.google.com';
        $dev = Vite::isRunningHot() ? self::devServer() : '';

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' https://www.googletagmanager.com{$dev}",
            "style-src 'self' 'unsafe-inline'{$dev}",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data:{$dev}",
            "connect-src 'self' {$analytics}{$dev}",
            "frame-src 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ];

        if (app()->isProduction()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /** The Vite dev server origin (and its websocket), only while `npm run dev` is running. */
    private static function devServer(): string
    {
        $url = trim((string) @file_get_contents(public_path('hot')));
        $parts = parse_url($url);

        if (! isset($parts['scheme'], $parts['host'])) {
            return '';
        }

        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
        $ws = ($parts['scheme'] === 'https' ? 'wss' : 'ws').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        return " {$origin} {$ws}";
    }
}
