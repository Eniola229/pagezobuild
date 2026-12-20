<?php

namespace App\Services\Domains;

use Illuminate\Support\Facades\Http;

/** Adds and removes customer domains on the cPanel account through the cPanel API. */
class CpanelDomains
{
    public function configured(): bool
    {
        $c = config('pagezo.domain');

        return ! empty($c['cpanel_host']) && ! empty($c['cpanel_user']) && ! empty($c['cpanel_token']);
    }

    private function http()
    {
        $c = config('pagezo.domain');

        return Http::withHeaders(['Authorization' => 'cpanel '.$c['cpanel_user'].':'.$c['cpanel_token']])
            ->timeout(30)->acceptJson();
    }

    private function base(): string
    {
        return 'https://'.config('pagezo.domain.cpanel_host').':2083';
    }

    /** API 2 call (Park module). */
    private function api2(string $module, string $func, array $params): array
    {
        $r = $this->http()->get($this->base().'/json-api/cpanel', array_merge([
            'cpanel_jsonapi_user' => config('pagezo.domain.cpanel_user'),
            'cpanel_jsonapi_apiversion' => 2,
            'cpanel_jsonapi_module' => $module,
            'cpanel_jsonapi_func' => $func,
        ], $params));

        $res = $r->json('cpanelresult') ?? [];
        $ok = (int) ($res['data'][0]['result'] ?? 0) === 1;

        if (! $ok) {
            $why = $res['data'][0]['reason'] ?? $res['error'] ?? ('HTTP '.$r->status());
            throw new \RuntimeException('cPanel: '.$why);
        }

        return $res;
    }

    /** Make the customer's domain an alias of the main Pagezo domain (same document root). */
    public function addDomain(string $host): void
    {
        $this->api2('Park', 'park', [
            'domain' => $host,
            'topdomain' => config('pagezo.primary_domain'),
        ]);
    }

    public function removeDomain(string $host): void
    {
        $this->api2('Park', 'unpark', ['domain' => $host]);
    }

    /** Ask cPanel to run AutoSSL now instead of waiting for its schedule. */
    public function runAutoSsl(): void
    {
        $this->http()->get($this->base().'/execute/SSL/start_autossl_check');
    }
}