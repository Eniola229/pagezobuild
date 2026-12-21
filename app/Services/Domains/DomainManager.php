<?php

namespace App\Services\Domains;

use App\Models\Site;
use App\Models\SiteDomain;
use App\Services\Sites\StaticSiteCache;
use App\Support\Hosts;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Seller custom domains. The driver comes from PAGEZO_DOMAIN_DRIVER:
 *  - pxxl (default): registered as a custom hostname on our Pxxl project; Pxxl issues the certificate.
 *  - cpanel: added to the cPanel account; ownership proven by TXT record or token URL.
 */
class DomainManager
{
    public function __construct(
        private readonly CpanelDomains $cpanel,
        private readonly PxxlDomains $pxxl,
    ) {
    }

    public function driver(): string
    {
        return str_starts_with((string) config('pagezo.domain_driver'), 'cpanel') ? 'cpanel' : 'pxxl';
    }

    public static function normalize(string $input): string
    {
        $host = preg_replace('#^https?://#', '', strtolower(trim($input)));

        return rtrim(explode('/', $host)[0], '.');
    }

    /** The "Name" the seller types in their DNS editor: www, shop, or @ for a root domain. */
    public static function recordName(string $host): string
    {
        $labels = explode('.', $host);
        $n = count($labels);
        // Two-part endings such as .com.ng or .co.uk
        $root = ($n >= 3 && strlen($labels[$n - 1]) === 2 && in_array($labels[$n - 2], ['com', 'co', 'org', 'net', 'edu', 'gov'], true)) ? 3 : 2;
        $sub = array_slice($labels, 0, max(0, $n - $root));

        return $sub === [] ? '@' : implode('.', $sub);
    }

    /** Attach a domain to a site (pending until verified). */
    public function attach(Site $site, string $host): SiteDomain
    {
        $host = self::normalize($host);
        if (! preg_match('/^(?=.{4,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$|^(?=.{4,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+xn--[a-z0-9-]+$/', $host)) {
            throw new DomainException('That does not look like a domain name, like myshop.com.');
        }

        // Platform hosts, their subdomains and the admin host can never be seller domains.
        if (Hosts::isPlatform($host) || Hosts::isAdmin($host)
            || collect(config('pagezo.domains'))->contains(fn ($d) => str_ends_with($host, '.'.$d))) {
            throw new DomainException('That domain belongs to the platform.');
        }

        if (SiteDomain::where('host', $host)->exists()) {
            throw new DomainException('That domain is already connected to a site.');
        }

        $domain = SiteDomain::create([
            'site_id' => $site->id, 'host' => $host, 'driver' => $this->driver(), 'status' => 'pending',
            'ssl_state' => 'pending', 'verify_token' => bin2hex(random_bytes(16)),
        ]);

        try {
            if ($domain->driver === 'cpanel') {
                $this->cpanel->addDomain($host);
            } else {
                $this->remember($domain, $this->pxxl->add($host));
            }
        } catch (\Throwable $e) {
            Log::warning('Add domain failed', ['host' => $host, 'error' => $e->getMessage()]);
            $domain->forceFill(['last_error' => mb_substr($e->getMessage(), 0, 490)])->save();
        }

        return $domain;
    }

    /** Check one domain now and refresh its status and SSL state. */
    public function check(SiteDomain $domain): SiteDomain
    {
        $wasActive = $domain->status === 'active';

        if ($this->driver() === 'cpanel') {
            $verified = $this->verify($domain);
            $ssl = $verified && $this->sslReady($domain->host);
            if ($verified && ! $wasActive) {
                try {
                    $this->cpanel->runAutoSsl();
                } catch (\Throwable $e) {
                    Log::warning('AutoSSL trigger failed', ['host' => $domain->host, 'error' => $e->getMessage()]);
                }
            }
        } else {
            try {
                $id = $domain->meta['pxxl']['id'] ?? null;
                $h = ($id ? $this->pxxl->get($id) : null) ?? $this->pxxl->add($domain->host);
                $why = null;
                if (($h['status'] ?? '') !== 'active') {
                    $why = $this->pxxl->verify($h['id']);
                    $h = $this->pxxl->get($h['id']) ?? $h;
                }
                $this->remember($domain, $h);
                $verified = ($h['status'] ?? '') === 'active';
                // Pxxl issues the certificate on the first request, so make one.
                $ssl = $verified && (($h['tls']['status'] ?? '') === 'active' || $this->sslReady($domain->host));
                $domain->forceFill(['driver' => 'pxxl', 'last_error' => $why && ! $verified ? mb_substr($why, 0, 490) : null]);
            } catch (\Throwable $e) {
                Log::warning('Pxxl check failed', ['host' => $domain->host, 'error' => $e->getMessage()]);
                $domain->forceFill(['last_error' => mb_substr($e->getMessage(), 0, 490), 'last_check_at' => now()])->save();

                return $domain;
            }
        }

        $domain->ssl_state = $ssl ? 'active' : 'pending';
        $domain->forceFill(['last_check_at' => now()]);

        if ($verified && ! $wasActive) {
            $domain->forceFill(['status' => 'active', 'verified_at' => now()])->save();
            $this->afterVerified($domain);
        }

        $domain->save();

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
        $domain->delete(); // the model releases it at Pxxl / cPanel
    }

    /** Remove the domain from the provider and drop its cached pages. */
    public function release(SiteDomain $domain): void
    {
        try {
            if ($domain->driver === 'cpanel') {
                $this->cpanel->removeDomain($domain->host);
            } else {
                $id = $domain->meta['pxxl']['id'] ?? $this->pxxl->find($domain->host)['id'] ?? null;
                if ($id) {
                    $this->pxxl->remove($id);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Remove domain failed', ['host' => $domain->host, 'error' => $e->getMessage()]);
        }

        StaticSiteCache::clearHost($domain->host);
    }

    /** Keep Pxxl's id and the DNS records it asked for. */
    private function remember(SiteDomain $domain, array $h): void
    {
        $meta = $domain->meta ?? [];
        $meta['pxxl'] = [
            'id' => $h['id'] ?? ($meta['pxxl']['id'] ?? null),
            'records' => ($h['records'] ?? []) ?: ($meta['pxxl']['records'] ?? []),
        ];
        $domain->forceFill(['meta' => $meta, 'last_error' => null])->save();
    }

    /** DNS records the seller must add: a list of type, name, value. */
    public function instructions(SiteDomain $domain): array
    {
        if ($this->driver() === 'cpanel') {
            return [
                ['type' => 'A', 'name' => self::recordName($domain->host), 'value' => config('pagezo.domain.server_ip')],
                ['type' => 'TXT', 'name' => '_pagezo.'.$domain->host, 'value' => $domain->verify_token],
            ];
        }

        return $domain->meta['pxxl']['records'] ?? [];
    }
}

class DomainException extends \RuntimeException
{
}
