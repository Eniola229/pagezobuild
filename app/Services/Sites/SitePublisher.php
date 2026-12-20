<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Models\SitePage;
use Illuminate\Support\Facades\DB;

/**
 * Publishing: turns every page of a site into its final HTML (which the static
 * cache then serves) and remembers which version is live. Unpublishing and
 * deleting clear the cache. Site-wide edits (theme, settings) republish
 * automatically when the site is live.
 */
class SitePublisher
{
    public function publish(Site $site): void
    {
        $host = $site->slug.'.'.config('pagezo.primary_domain');

        DB::transaction(function () use ($site) {
            $site->forceFill(['status' => 'published', 'published_at' => now(), 'published_version' => $site->published_version + 1])->save();
            // Everything the customer built goes live together; unpublishing flips nothing (the site flag rules).
            $site->pages()->update(['status' => 'published']);
        });

        $this->writeCache($site, $host);
    }

    public function unpublish(Site $site): void
    {
        $site->forceFill(['status' => 'draft'])->save();
        StaticSiteCache::clearHost($site->slug.'.'.config('pagezo.primary_domain'));

        // Custom domains stop answering too.
        foreach ($site->domains as $d) {
            StaticSiteCache::clearHost($d->host);
        }
    }

    public function suspend(Site $site): void
    {
        $site->forceFill(['admin_status' => 'suspended'])->save();
        $this->unpublishCacheOnly($site);
    }

    public function resume(Site $site): void
    {
        $site->forceFill(['admin_status' => 'active'])->save();

        if ($site->isPublished()) {
            $this->writeCache($site, $site->slug.'.'.config('pagezo.primary_domain'));
            foreach ($site->domains as $d) {
                if ($d->status === 'active') {
                    $this->writeCache($site, $d->host);
                }
            }
        }
    }

    /** Called after any edit to a live site: refresh the cached files. */
    public function refresh(Site $site): void
    {
        if (! $site->isPublished()) {
            return;
        }

        $this->writeCache($site, $site->slug.'.'.config('pagezo.primary_domain'));
        foreach ($site->domains()->where('status', 'active')->get() as $d) {
            $this->writeCache($site, $d->host);
        }
    }

    public function writeCache(Site $site, string $host): void
    {
        $pages = $site->pages()->where('status', 'published')->get();
        if ($pages->isEmpty()) {
            $home = $site->pages()->orderByDesc('is_home')->orderBy('sort_order')->first();
            if ($home && $home->status !== 'published') {
                $pages = collect([$home]);
            }
        }

        foreach ($site->domains()->where('status', 'active')->pluck('host')->push($host) as $h) {
            StaticSiteCache::clearHost($h);
            foreach ($pages as $page) {
                /** @var SitePage $page */
                $path = $page->slug === 'home' ? '/' : '/'.$page->slug;
                StaticSiteCache::write($h, $path, SiteRenderer::page($site, $page, 'static'));
            }
            // A friendly 404 so stray paths do not hit Laravel.
            if ($pages->isNotEmpty()) {
                StaticSiteCache::write($h, '/404', self::notFound($site));
            }
        }
    }

    private function unpublishCacheOnly(Site $site): void
    {
        StaticSiteCache::clearHost($site->slug.'.'.config('pagezo.primary_domain'));
        foreach ($site->domains as $d) {
            StaticSiteCache::clearHost($d->host);
        }
    }

    private function notFound(Site $site): string
    {
        $name = htmlspecialchars($site->name, ENT_QUOTES, 'UTF-8');

        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Not found | '.$name.'</title></head>'
            .'<body style="font-family:sans-serif;text-align:center;padding:80px 20px"><h1>Page not found</h1><p><a href="/">Back to the home page</a></p></body></html>';
    }
}
