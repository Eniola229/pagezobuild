<?php

namespace App\Services\Tracking;

use App\Models\TrackingEvent;
use Illuminate\Support\Facades\Http;

/** Meta Conversions API: POST https://graph.facebook.com/{version}/{pixel}/events */
class MetaDriver implements TrackingDriver
{
    public function key(): string
    {
        return 'meta';
    }

    public function configured(): bool
    {
        return (bool) (config('tracking.services.meta.pixel_id') && config('tracking.services.meta.access_token'));
    }

    public function send(TrackingEvent $event): void
    {
        $c = config('tracking.services.meta');
        $p = $event->payload;
        $u = $p['user'] ?? [];

        $user = array_filter([
            'em' => ! empty($u['email_hash']) ? [$u['email_hash']] : null,
            'external_id' => ! empty($u['external_id']) ? [$u['external_id']] : null,
            'client_ip_address' => $u['ip'] ?? null,
            'client_user_agent' => $u['ua'] ?? null,
            'fbp' => $u['fbp'] ?? null,
            'fbc' => $u['fbc'] ?? null,
        ]);

        $web = ! empty($user['client_user_agent']) && ! empty($p['url']);

        $data = array_filter([
            'event_name' => $p['name'],
            'event_time' => $p['time'],
            'event_id' => $event->event_id,
            'action_source' => $web ? 'website' : 'system_generated',
            'event_source_url' => $web ? $p['url'] : null,
            'user_data' => $user,
            'custom_data' => isset($p['value']) ? ['currency' => strtolower($p['currency'] ?? 'usd'), 'value' => $p['value']] : null,
        ]);

        $body = ['data' => [$data]];
        if (! empty($c['test_event_code'])) {
            $body['test_event_code'] = $c['test_event_code'];
        }

        $r = Http::timeout(15)->asJson()->post("https://graph.facebook.com/{$c['graph_version']}/{$c['pixel_id']}/events?access_token=".urlencode($c['access_token']), $body);

        if ($r->failed()) {
            throw new \RuntimeException('Meta said: '.($r->json('error.message') ?: 'HTTP '.$r->status()));
        }
    }
}
