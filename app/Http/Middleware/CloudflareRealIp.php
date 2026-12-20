<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * When the request really came through Cloudflare, use the visitor's own IP
 * (CF-Connecting-IP) so rate limits and the audit log are correct.
 * Requests that did not come from a Cloudflare address are left alone.
 */
class CloudflareRealIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $remote = (string) $request->server->get('REMOTE_ADDR');
        $visitor = $request->headers->get('CF-Connecting-IP');

        if ($remote !== '' && $visitor && filter_var($visitor, FILTER_VALIDATE_IP)
            && IpUtils::checkIp($remote, config('pagezo.cloudflare_ranges'))) {
            $request->server->set('REMOTE_ADDR', $visitor);

            if ($request->headers->get('X-Forwarded-Proto') === 'https') {
                $request->server->set('HTTPS', 'on');
                $request->server->set('SERVER_PORT', 443);
            }
        }

        return $next($request);
    }
}
