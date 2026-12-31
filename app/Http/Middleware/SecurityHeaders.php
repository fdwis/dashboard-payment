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

        $referrerPolicy = $request->attributes->get('dashboard.referrer_policy');

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($request));
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set(
            'Referrer-Policy',
            is_string($referrerPolicy) && $referrerPolicy !== ''
                ? $referrerPolicy
                : 'strict-origin-when-cross-origin',
        );

        if ($request->attributes->get('dashboard.secret_revealed') === true
            || $request->attributes->get('dashboard.no_store') === true) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    private function contentSecurityPolicy(Request $request): string
    {
        $scriptSrc = ["'self'"];
        $styleSrc = ["'self'", "'unsafe-inline'"];
        $connectSrc = ["'self'"];
        $formAction = ["'self'"];
        $nonce = $request->attributes->get('dashboard.csp_nonce');

        if (is_string($nonce) && preg_match('/^[A-Za-z0-9+\/=_-]{16,128}$/', $nonce) === 1) {
            $scriptSrc[] = "'nonce-".$nonce."'";
        }

        $formActionOrigin = $this->formActionOrigin($request);

        if ($formActionOrigin !== null) {
            $formAction[] = $formActionOrigin;
        }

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
            'form-action '.implode(' ', array_unique($formAction)),
            "frame-ancestors 'none'",
        ];

        return implode('; ', $directives);
    }

    private function formActionOrigin(Request $request): ?string
    {
        $url = $request->attributes->get('dashboard.csp_form_action_url');

        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        $port = $parts['port'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true)
            || $host === ''
            || preg_match('/[\x00-\x20\x7f;,\'"]/', $host) === 1
            || ($port !== null && ($port < 1 || $port > 65535))) {
            return null;
        }

        return $scheme.'://'.$host.($port !== null ? ':'.$port : '');
    }
}
