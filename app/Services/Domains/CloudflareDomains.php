<?php

namespace App\Services\Domains;

use Illuminate\Support\Facades\Http;

/** Seller domains as Cloudflare for SaaS "custom hostnames". */
class CloudflareDomains
{
    public function configured(): bool
    {
        return (bool) (config('cloudflare.api_token') && config('cloudflare.zone_id') && config('cloudflare.cname_target'));
    }

    private function call(string $method, string $path = '', array $data = []): array
    {
        if (! $this->configured()) {
            throw new \RuntimeException('Cloudflare is not set up (CF_API_TOKEN, CF_ZONE_ID, CF_CNAME_TARGET).');
        }

        $url = 'https://api.cloudflare.com/client/v4/zones/'.config('cloudflare.zone_id').'/custom_hostnames'.$path;
        $r = Http::withToken(config('cloudflare.api_token'))->timeout(20)->acceptJson()->send($method, $url, $data);

        if (! $r->successful() || $r->json('success') !== true) {
            throw new \RuntimeException('Cloudflare: '.($r->json('errors.0.message') ?? 'HTTP '.$r->status()));
        }

        return $r->json('result') ?? [];
    }

    private function sslSettings(): array
    {
        // HTTP validation: the certificate is issued once the CNAME points at us. No extra record needed.
        return ['method' => 'http', 'type' => 'dv'];
    }

    public function find(string $host): ?array
    {
        return $this->call('GET', '', ['query' => ['hostname' => $host]])[0] ?? null;
    }

    /** Create the hostname, or return the one that already exists. */
    public function add(string $host): array
    {
        return $this->find($host) ?? $this->call('POST', '', ['json' => ['hostname' => $host, 'ssl' => $this->sslSettings()]]);
    }

    /** Latest state. Pending hostnames are nudged so Cloudflare re-validates now. */
    public function refresh(string $host): array
    {
        $h = $this->add($host);

        if (($h['status'] ?? '') !== 'active' || ($h['ssl']['status'] ?? '') !== 'active') {
            try {
                $h = $this->call('PATCH', '/'.$h['id'], ['json' => ['ssl' => $this->sslSettings()]]);
            } catch (\Throwable) {
                // Keep the state we already have.
            }
        }

        return $h;
    }

    public function remove(string $host): void
    {
        if ($h = $this->find($host)) {
            $this->call('DELETE', '/'.$h['id']);
        }
    }
}
