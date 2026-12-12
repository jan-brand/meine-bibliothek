<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LibrarySecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response=$next($request);
        $response->headers->set('Cache-Control','private, no-store, max-age=0');
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('X-Frame-Options','DENY');
        $response->headers->set('Referrer-Policy','no-referrer');
        $response->headers->set('Permissions-Policy','camera=(self), microphone=(), geolocation=()');
        $response->headers->set('X-Robots-Tag','noindex, nofollow, noarchive');
        // Existing inline confirmation handlers and Vite development mode need compatibility.
        $response->headers->set('Content-Security-Policy',"frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'");
        if($request->isSecure() && config('library_security.hsts')){
            $response->headers->set('Strict-Transport-Security','max-age=31536000');
        }
        return $response;
    }
}
