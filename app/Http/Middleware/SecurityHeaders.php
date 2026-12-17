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

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($request->attributes->get('dashboard.secret_revealed') === true) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $scriptSrc = ["'self'"];
        $styleSrc = ["'self'", "'unsafe-inline'"];
        $connectSrc = ["'self'"];

        $hotFile = public_path('hot');

        if (is_file($hotFile)) {
            $devUrl = trim((string) file_get_contents($hotFile));

            if ($devUrl !== '') {
                $parts = parse_url($devUrl);
                $scheme = $parts['scheme'] ?? 'http';
                $host = $parts['host'] ?? 'localhost';
                $port = $parts['port'] ?? null;
                $origin = $scheme.'://'.$host.($port ? ':'.$port : '');
                $wsOrigin = ($scheme === 'https' ? 'wss' : 'ws').'://'.$host.($port ? ':'.$port : '');

                $scriptSrc[] = $origin;
                $styleSrc[] = $origin;
                $connectSrc[] = $origin;
                $connectSrc[] = $wsOrigin;
            }
        }

        $directives = [
            "default-src 'self'",
            'script-src '.implode(' ', array_unique($scriptSrc)),
            'style-src '.implode(' ', array_unique($styleSrc)),
            "img-src 'self' data:",
            "font-src 'self' data:",
            'connect-src '.implode(' ', array_unique($connectSrc)),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];

        return implode('; ', $directives);
    }
}
