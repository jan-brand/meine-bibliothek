<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;

class TrustLibraryProxy
{
    public function handle(Request $request, Closure $next)
    {
        if(!config('library_security.trust_local_proxy'))return $next($request);
        $previous=SymfonyRequest::getTrustedProxies();
        $headers=SymfonyRequest::getTrustedHeaderSet();
        SymfonyRequest::setTrustedProxies(['127.0.0.1','::1'],Request::HEADER_X_FORWARDED_FOR|Request::HEADER_X_FORWARDED_PROTO|Request::HEADER_X_FORWARDED_PORT);
        try{return $next($request);}
        finally{SymfonyRequest::setTrustedProxies($previous,$headers);}
    }
}
