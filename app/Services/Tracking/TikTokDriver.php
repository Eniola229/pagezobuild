<?php

namespace App\Services\Tracking;

use App\Models\TrackingEvent;
use Illuminate\Support\Facades\Http;

/** TikTok Events API 2.0: POST https://business-api.tiktok.com/open_api/v1.3/event/track/ */
class TikTokDriver implements TrackingDriver
{
    public function key(): string
    {
        return 'tiktok';
    }

    public function configured(): bool
    {
        return (bool) (config('tracking.services.tiktok.pixel_id') && config('tracking.services.tiktok.access_token'));
    }

    public function send(TrackingEvent $event): void
    {
        $c = config('tracking.services.tiktok');
        $p = $event->payload;
        $u = $p['user'] ?? [];

        $item = [
            'event' => $p['name'],
            'event_time' => $p['time'],
            'event_id' => $event->event_id,
            'user' => array_filter([
                'email' => $u['email_hash'] ?? null,
                'external_id' => $u['external_id'] ?? null,
                'ip' => $u['ip'] ?? null,
                'user_agent' => $u['ua'] ?? null,
                'ttclid' => $u['ttclid'] ?? null,
                'ttp' => $u['ttp'] ?? null,
            ]),
            'page' => array_filter(['url' => $p['url'] ?? null]),
            'properties' => isset($p['value']) ? ['currency' => strtoupper($p['currency'] ?? 'USD'), 'value' => $p['value']] : new \stdClass(),
        ];

        $body = ['event_source' => 'web', 'event_source_id' => $c['pixel_id'], 'data' => [$item]];
        if (! empty($c['test_event_code'])) {
            $body['test_event_code'] = $c['test_event_code'];
        }

        $r = Http::timeout(15)->withHeaders(['Access-Token' => $c['access_token']])->asJson()
            ->post('https://business-api.tiktok.com/open_api/v1.3/event/track/', $body);

        if ($r->failed() || (int) $r->json('code', -1) !== 0) {
            throw new \RuntimeException('TikTok said: '.($r->json('message') ?: 'HTTP '.$r->status()));
        }
    }
}
