<?php

namespace App\Services\Domains;

use App\Models\Site;
use App\Models\SiteDomain;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Custom domains on cPanel.
 *
 * When a seller connects a domain, the app adds it to cPanel through the cPanel API
 * (as an alias of the main Pagezo domain), so nobody has to add it by hand. The seller
 * only adds DNS records at their registrar. Once the domain verifies, the app triggers
 * AutoSSL, and the certificate is issued once DNS points at this server.
 *
 * Ownership is verified by either:
 *  - a TXT record _pagezo.{host} holding the verify token, or
 *  - the token file at http(s)://{host}/.well-known/pagezo-verify/{token}
 */
class DomainManager
{
    public function __construct(private readonly CpanelDomains $cpanel)
    {
    }

    /** Attach a domain to a site (pending until verified). */
    public function attach(Site $site, string $host): SiteDomain
    {
        $host = strtolower(rtrim(trim($host), '.'));
        if (! filter_var('https://'.$host, FILTER_VALIDATE_URL) || str_contains($host, '/')) {
            throw new DomainException('That does not look like a domain name, like myshop.com.');
        }

        // Platform hosts and the admin host can never be seller domains.
        if (\App\Support\Hosts::isPlatform($host) || \App\Support\Hosts::isAdmin($host)) {
            throw new DomainException('That domain belongs to the platform.');
        }

        if (SiteDomain::where('host', $host)->exists()) {
            throw new DomainException('That domain is already connected to a site.');
        }

        $domain = SiteDomain::create([
            'site_id' => $site->id, 'host' => $host, 'driver' => 'cpanel', 'status' => 'pending',
            'ssl_state' => 'pending', 'verify_token' => bin2hex(random_bytes(16)),
        ]);

        try {
            $this->cpanel->addDomain($host);
        } catch (\Throwable $e) {
            Log::warning('cPanel add domain failed', ['host' => $host, 'error' => $e->getMessage()]);
            $domain->forceFill(['last_error' => mb_substr($e->getMessage(), 0, 490)])->save();
        }

        return $domain;
    }

    /** Check one domain now: verify ownership, trigger AutoSSL, and refresh the SSL state. */
    public function check(SiteDomain $domain): SiteDomain
    {
        $verified = $this->verify($domain);

        if ($verified && $domain->status !== 'active') {
            $domain->forceFill(['status' => 'active', 'verified_at' => now()])->save();
            $this->afterVerified($domain);

            try {
                $this->cpanel->runAutoSsl();
            } catch (\Throwable $e) {
                Log::warning('AutoSSL trigger failed', ['host' => $domain->host, 'error' => $e->getMessage()]);
            }
        }

        // SSL counts as ready once HTTPS answers with a valid certificate.
        if ($domain->status === 'active' && $domain->ssl_state !== 'active') {
            $domain->ssl_state = $this->sslReady($domain->host) ? 'active' : 'pending';
        }

        $domain->forceFill(['last_check_at' => now()])->save();

        return $domain;
    }

    public function verify(SiteDomain $domain): bool
    {
        // 1) TXT record _pagezo.{host}
        if ($records = @dns_get_record('_pagezo.'.$domain->host, DNS_TXT)) {
            foreach ($records as $r) {
                if (str_contains($r['txt'] ?? '', $domain->verify_token)) {
                    return true;
                }
            }
        }

        // 2) token file over HTTP, then HTTPS (the certificate does not exist yet at first)
        foreach (['http', 'https'] as $scheme) {
            try {
                $r = Http::timeout(8)->get($scheme.'://'.$domain->host.'/.well-known/pagezo-verify/'.$domain->verify_token);
                if ($r->successful() && str_contains($r->body(), $domain->verify_token)) {
                    return true;
                }
            } catch (\Throwable) {
            }
        }

        return false;
    }

    private function sslReady(string $host): bool
    {
        try {
            return Http::timeout(8)->get('https://'.$host.'/')->status() < 500;
        } catch (\Throwable) {
            return false;
        }
    }

    private function afterVerified(SiteDomain $domain): void
    {
        $site = $domain->site;
        $site->domains()->update(['is_primary' => false]);
        $domain->forceFill(['is_primary' => true])->save();

        if ($site->isPublished()) {
            app(\App\Services\Sites\SitePublisher::class)->refresh($site);
        }
    }

    public function detach(SiteDomain $domain): void
    {
        if ($domain->driver === 'cpanel') {
            try {
                $this->cpanel->removeDomain($domain->host);
            } catch (\Throwable $e) {
                Log::warning('cPanel remove domain failed', ['host' => $domain->host, 'error' => $e->getMessage()]);
            }
        }

        StaticSiteCacheForget::for($domain->host);
        $domain->delete();
    }

    /** DNS records the seller must add. */
    public function instructions(SiteDomain $domain): array
    {
        return [
            'txt' => ['name' => '_pagezo.'.$domain->host, 'value' => $domain->verify_token],
            'root' => ['type' => 'A', 'name' => '@', 'value' => config('pagezo.domain.server_ip')],
            'www' => ['type' => 'CNAME', 'name' => 'www', 'value' => $domain->host],
            'ssl_note' => 'The SSL certificate is issued automatically once the domain points at us (usually within a few minutes to a few hours).',
        ];
    }
}

class DomainException extends \RuntimeException
{
}

/** Tiny alias so detach does not need the full namespace. */
class StaticSiteCacheForget
{
    public static function for(string $host): void
    {
        \App\Services\Sites\StaticSiteCache::clearHost($host);
    }
}