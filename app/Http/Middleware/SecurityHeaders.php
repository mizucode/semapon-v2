<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $publicPage = $request->routeIs('home', 'tracking.*', 'login', 'register', 'password.*', 'terms', 'privacy');
        if ($publicPage) {
            Vite::useCspNonce();
        }

        $response = $next($request);
        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', $request->routeIs('tracking.show', 'password.reset') ? 'no-referrer' : 'strict-origin-when-cross-origin');

        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if ($request->user() && ! $publicPage) {
            $headers->set('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'");
            $headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(self)');
            $headers->set('Referrer-Policy', 'same-origin');
        }

        if ($request->user() || $request->routeIs('tracking.show', 'login', 'register', 'password.*') || $request->hasHeader('X-Livewire')) {
            $headers->set('Cache-Control', 'private, no-store');
        }

        if ($publicPage) {
            $headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
            $policy = "base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; frame-src 'self' https://challenges.cloudflare.com";
            if (! app()->environment('local')) {
                $nonce = Vite::cspNonce();
                $policy .= "; script-src 'self' 'nonce-{$nonce}' 'unsafe-eval' https://challenges.cloudflare.com; connect-src 'self' https://challenges.cloudflare.com";
            }
            $headers->set('Content-Security-Policy', $policy);
            $headers->set('Content-Security-Policy-Report-Only', "script-src 'self' https://challenges.cloudflare.com; object-src 'none'");
        }

        return $response;
    }
}
