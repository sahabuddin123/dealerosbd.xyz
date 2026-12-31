<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    /**
     * Append defensive HTTP security headers to all web responses.
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (method_exists($response, 'headers') || isset($response->headers)) {
            $response->headers->set('X-Content-Type-Options', 'nosniff', false);
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
            $response->headers->set('X-XSS-Protection', '1; mode=block', false);
            $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()', false);
            $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none', false);
            if ($request->isSecure()) {
                $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
            }
        }

        return $response;
    }
}
