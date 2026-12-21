<?php

namespace App\Services\Domains;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Seller domains as Pxxl "custom hostnames". */
class PxxlDomains
{
    private function send(string $method, string $path = '', array $options = []): Response
    {
        if (! config('pxxl.api_key') || ! config('pxxl.project_id')) {
            throw new \RuntimeException('Pxxl is not set up (PXXL_API_KEY, PXXL_PROJECT_ID).');
        }

        $url = 'https://server.pxxl.app/api/v3/projects/'.config('pxxl.project_id').'/custom-hostnames'.$path;

        return Http::withToken(config('pxxl.api_key'))->timeout(20)->acceptJson()->send($method, $url, $options);
    }

    private function ok(Response $r): Response
    {
        if (! $r->successful() || $r->json('error') === true) {
            $why = $r->json('message') ?? $r->json('error.message') ?? $r->json('code') ?? 'HTTP '.$r->status();
            throw new \RuntimeException('Pxxl: '.(is_string($why) ? $why : 'HTTP '.$r->status()));
        }

        return $r;
    }

    /** One hostname by id, or null if it no longer exists. */
    public function get(string $id): ?array
    {
        $r = $this->send('GET', '/'.$id);

        return $r->status() === 404 ? null : $this->ok($r)->json('customHostname');
    }

    public function find(string $host): ?array
    {
        $r = $this->ok($this->send('GET', '', ['query' => ['q' => $host]]));
        $list = $r->json('customHostnames') ?? $r->json('data') ?? $r->json('items') ?? [];

        return collect($list)->firstWhere('hostname', $host);
    }

    /** Add the hostname, or return the one already on the project. */
    public function add(string $host): array
    {
        $r = $this->send('POST', '', ['json' => ['hostname' => $host]]);

        if ((! $r->successful() || $r->json('error') === true) && ($existing = $this->find($host))) {
            return $existing;
        }

        return $this->ok($r)->json('customHostname') ?? throw new \RuntimeException('Pxxl sent an unexpected reply.');
    }

    /** Ask Pxxl to check DNS now. Returns the reason it is still waiting, if any. */
    public function verify(string $id): ?string
    {
        $reason = $this->ok($this->send('POST', '/'.$id.'/verify'))->json('reason');

        return is_string($reason) ? $reason : null;
    }

    public function remove(string $id): void
    {
        $r = $this->send('DELETE', '/'.$id);

        if ($r->status() !== 404) {
            $this->ok($r);
        }
    }
}
