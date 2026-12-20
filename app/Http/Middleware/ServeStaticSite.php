<?php

namespace App\Http\Middleware;

use App\Services\Sites\StaticSiteCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves published seller sites as plain HTML files from
 * storage/app/static-sites/{host}/{path}/index.html. Runs first in the global
 * stack, so a published page is one file read (fast and light on shared
 * hosting) instead of a full Laravel boot. Anything not cached falls through
 * to the normal app (live render, drafts, 404s).
 */
class ServeStaticSite
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $host = $request->getHost();
            if ($host && StaticSiteCache::cacheable($host)) {
                $file = StaticSiteCache::fileFor($host, $request->getPathInfo());
                if ($file) {
                    return new Response(file_get_contents($file), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
                }
            }
        } catch (\Throwable) {
            // Cache trouble must never break the site: fall through to the app.
        }

        return $next($request);
    }
}
