<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requests proxied through Netlify (yugiohverseny.hu/api/*) arrive from a
 * Netlify edge IP; Netlify passes the visitor's real IP in this header.
 *
 * The header could be spoofed by calling the API directly, but the client IP
 * is only used for anonymous visit hashing and rate limiting.
 */
class UseNetlifyClientIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->header('X-Nf-Client-Connection-Ip');

        if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP)) {
            $request->server->set('REMOTE_ADDR', $ip);
            $request->headers->remove('X-Forwarded-For');
        }

        return $next($request);
    }
}
