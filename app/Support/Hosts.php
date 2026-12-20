<?php

namespace App\Support;

/**
 * Works out what a host name means. Everything comes from config/pagezo.php (.env).
 *
 *  admin      the admin panel host
 *  platform   the marketing site and user dashboard (any listed platform domain)
 *  site       a seller site: {slug}.{platform-domain}
 *  custom     any other host (a seller's own domain)
 */
class Hosts
{
    public static function clean(string $host): string
    {
        return strtolower(rtrim(trim($host), '.'));
    }

    public static function isAdmin(string $host): bool
    {
        return self::clean($host) === config('pagezo.admin_host');
    }

    public static function isPlatform(string $host): bool
    {
        return in_array(self::clean($host), config('pagezo.domains'), true);
    }

    /** The free-subdomain slug for this host, or null. */
    public static function siteSlug(string $host): ?string
    {
        $host = self::clean($host);

        foreach (config('pagezo.domains') as $domain) {
            $suffix = '.'.$domain;

            if (str_ends_with($host, $suffix)) {
                $label = substr($host, 0, -strlen($suffix));

                if ($label !== '' && ! str_contains($label, '.') && ! in_array($label, config('pagezo.reserved_slugs'), true)) {
                    return $label;
                }

                return null;
            }
        }

        return null;
    }

    public static function kind(string $host): string
    {
        if (self::isAdmin($host)) {
            return 'admin';
        }

        if (self::isPlatform($host)) {
            return 'platform';
        }

        return self::siteSlug($host) !== null ? 'site' : 'custom';
    }

    public static function primaryUrl(string $path = ''): string
    {
        return config('pagezo.scheme').'://'.config('pagezo.primary_domain').'/'.ltrim($path, '/');
    }

    public static function adminUrl(string $path = ''): string
    {
        return config('pagezo.scheme').'://'.config('pagezo.admin_host').'/'.ltrim($path, '/');
    }
}
