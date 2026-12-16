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

        $headers = [
            'X-Content-Type-Options'      => 'nosniff',
            'X-Frame-Options'             => 'SAMEORIGIN',
            'Referrer-Policy'             => 'strict-origin-when-cross-origin',
            'Permissions-Policy'          => 'camera=(), geolocation=(), payment=(self), microphone=(self)',
            'Cross-Origin-Opener-Policy'  => 'same-origin-allow-popups',
        ];
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=63072000; includeSubDomains; preload';
        }
        foreach ($headers as $k => $v) {
            $response->headers->set($k, $v, false);
        }
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
