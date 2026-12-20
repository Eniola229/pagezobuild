<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\Sites\SiteRenderer;
use App\Support\Hosts;
use Illuminate\Http\Request;

/**
 * Renders a published seller site on its own host ({slug}.domain or the
 * seller's custom domain). Published pages are normally answered by the static
 * cache before Laravel boots; this live path covers drafts the owner is
 * previewing, cache misses, and the 404 page.
 */
class SiteController extends Controller
{
    public function __invoke(Request $request, string $path = '')
    {
        $host = $request->getHost();

        if (Hosts::isPlatform($host) || Hosts::isAdmin($host)) {
            abort(404);
        }

        // Resolve the site: free subdomain slug first, then a verified custom domain.
        $slug = Hosts::siteSlug($host);
        $site = $slug
            ? Site::where('slug', $slug)->first()
            : Site::whereHas('domains', fn ($d) => $d->where('host', Hosts::clean($host))->where('status', 'active'))->first();

        if (! $site || $site->admin_status !== 'active') {
            return response()->view('errors.site-not-found', ['host' => $host, 'slug' => $slug], 404);
        }

        $page = $site->pages()->orderByDesc('is_home')->orderBy('sort_order')->where('slug', \App\Services\Sites\StaticSiteCache::slugForPath($path))->first();

        if (! $page) {
            if ($path === '' && $site->status === 'published') {
                return response()->view('errors.site-not-found', ['host' => $host, 'slug' => $slug, 'siteName' => $site->name], 404);
            }

            // A draft site with no home page yet: say so plainly for the owner.
            if ($path === '') {
                return response('<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Coming soon</title></head>'
                    .'<body style="font-family:sans-serif;text-align:center;padding:80px 20px"><h1>'.e($site->name).' is being built</h1><p>Check back soon.</p></body></html>', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
            }

            return response()->view('errors.site-not-found', ['host' => $host, 'slug' => $slug, 'siteName' => $site->name], 404);
        }

        // Owners may preview drafts; visitors only see published pages.
        $isOwner = $request->user('web')?->id === $site->user_id;
        if ($site->status !== 'published' && ! $isOwner) {
            return response()->view('errors.site-not-found', ['host' => $host, 'slug' => $slug, 'siteName' => $site->name], 404);
        }

        return response(SiteRenderer::page($site, $page, 'live'), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
