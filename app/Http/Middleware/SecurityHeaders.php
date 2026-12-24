<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Spec 4.1 "Headers": a Content-Security-Policy without inline scripts, no framing, no MIME sniffing and no referrer,
 * so a token in a link's path never leaks to another site.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->policy($nonce));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Frame-Options', 'DENY');

        return $response;
    }

    private function policy(string $nonce): string
    {
        $connect = ["'self'"];
        $host = config('broadcasting.connections.reverb.options.host');
        if (is_string($host) && $host !== '') {
            $connect[] = 'wss://'.$host;
        }

        $scripts = ["'self'", "'nonce-{$nonce}'"];
        $styles = ["'self'"];
        if (Vite::isRunningHot()) {
            // Development only: the Vite server serves scripts and injects styles itself.
            $origin = rtrim((string) file_get_contents(Vite::hotFile()));
            $scripts[] = $origin;
            $styles[] = $origin;
            $styles[] = "'unsafe-inline'";
            $connect[] = $origin;
            $connect[] = preg_replace('#^http#', 'ws', $origin);
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', $scripts),
            'style-src '.implode(' ', $styles),
            "img-src 'self' data:",
            "font-src 'self'",
            'connect-src '.implode(' ', $connect),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
