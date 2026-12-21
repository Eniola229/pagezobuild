<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Cloudflare Worker calls the host (Pxxl) on one address and sends the real
 * one in X-Pagezo-Host. Put it back, but only when the shared secret matches.
 */
class CloudflareEdgeHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('cloudflare.edge_secret');
        $host = strtolower((string) $request->headers->get('X-Pagezo-Host'));

        if ($secret !== '' && hash_equals($secret, (string) $request->headers->get('X-Pagezo-Edge'))
            && preg_match('/^[a-z0-9.-]{1,253}$/', $host)) {
            $request->headers->set('Host', $host);
            $request->server->set('HTTP_HOST', $host);
            $request->server->set('SERVER_NAME', $host);
            $request->server->set('HTTPS', 'on');
            $request->server->set('SERVER_PORT', 443);

            $ip = (string) $request->headers->get('X-Pagezo-Ip');
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                $request->server->set('REMOTE_ADDR', $ip);
            }
        }

        $request->headers->remove('X-Pagezo-Edge');

        return $next($request);
    }
}
