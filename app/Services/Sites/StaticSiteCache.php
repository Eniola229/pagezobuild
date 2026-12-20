<?php

namespace App\Services\Sites;

use App\Support\Hosts;
use Illuminate\Support\Facades\File;

/**
 * Published sites are cached as plain HTML files under
 * storage/app/static-sites/{host}/{path}. The ServeStaticSite middleware
 * checks here before Laravel boots anything heavy, so published sites are
 * served with one file read. Editing a page clears the cache; publishing
 * writes it. Nothing touches the web server config, so it works on shared
 * cPanel with no changes.
 */
class StaticSiteCache
{
    public static function root(): string
    {
        return storage_path('app/static-sites');
    }

    private static function safeHost(string $host): string
    {
        return preg_replace('/[^a-z0-9.-]/', '', strtolower($host));
    }

    private static function safePath(string $path): string
    {
        $path = '/'.ltrim($path, '/');
        $path = preg_replace('#\.{2,}#', '.', $path);

        return rtrim(preg_replace('/[^a-zA-Z0-9\/._-]/', '_', $path), '/');
    }

    /** Where the HTML for $host/$path lives, or null if it is not cached. */
    public static function fileFor(string $host, string $path): ?string
    {
        $file = self::root().'/'.self::safeHost($host).self::safePath($path).'/index.html';

        return is_file($file) ? $file : null;
    }

    public static function write(string $host, string $path, string $html): void
    {
        $dir = self::root().'/'.self::safeHost($host).self::safePath($path);
        if (! File::exists($dir) && ! File::makeDirectory($dir, 0775, true)) {
            return;
        }

        File::put($dir.'/index.html', $html);
    }

    public static function clearHost(string $host): void
    {
        File::deleteDirectory(self::root().'/'.self::safeHost($host));
    }

    public static function clearAll(): void
    {
        File::deleteDirectory(self::root());
    }

    /** Which page slug should answer this path on a site (home = /). */
    public static function slugForPath(string $path): string
    {
        $path = trim($path, '/');
        if ($path === '' || $path === 'index.php') {
            return 'home';
        }

        return explode('/', $path)[0];
    }

    /** Host kinds that may ever hit the cache (never admin or platform domains). */
    public static function cacheable(string $host): bool
    {
        return ! Hosts::isAdmin($host) && ! Hosts::isPlatform($host);
    }
}
