<?php

namespace App\Services\Tracking;

use App\Models\TrackingEvent;
use Illuminate\Support\Facades\Http;

/** X Ads API conversions: POST https://ads-api.x.com/12/measurement/conversions/{pixel_id}, signed with OAuth 1.0a. */
class XDriver implements TrackingDriver
{
    public function key(): string
    {
        return 'x';
    }

    public function configured(): bool
    {
        $c = config('tracking.services.x');

        return (bool) ($c['pixel_id'] && $c['consumer_key'] && $c['consumer_secret'] && $c['access_token'] && $c['access_secret']);
    }

    public function send(TrackingEvent $event): void
    {
        $c = config('tracking.services.x');
        $p = $event->payload;
        $u = $p['user'] ?? [];

        $ids = [];
        if (! empty($u['twclid'])) {
            $ids[] = ['twclid' => $u['twclid']];
        }
        if (! empty($u['email_hash'])) {
            $ids[] = ['hashed_email' => $u['email_hash']];
        }
        if (! $ids) {
            throw new \RuntimeException('X needs an email or a click id to match the event. None was available.');
        }
        if (! empty($u['ip']) && ! empty($u['ua'])) {
            $ids[] = ['ip_address' => $u['ip'], 'user_agent' => $u['ua']];
        }

        $conversion = array_filter([
            'conversion_time' => gmdate('Y-m-d\TH:i:s.000\Z', $p['time']),
            'event_id' => $p['x_event_id'] ?? null,
            'identifiers' => $ids,
            'conversion_id' => $event->event_id,
            'value' => isset($p['value']) ? number_format($p['value'], 2, '.', '') : null,
            'number_items' => 1,
        ]);

        $url = 'https://ads-api.x.com/12/measurement/conversions/'.$c['pixel_id'];

        $r = Http::timeout(15)->withHeaders(['Authorization' => $this->oauth('POST', $url, $c)])->asJson()->post($url, ['conversions' => [$conversion]]);

        if ($r->failed()) {
            throw new \RuntimeException('X said: '.($r->json('errors.0.message') ?: 'HTTP '.$r->status()));
        }
    }

    /** OAuth 1.0a header. The body is JSON, so only the oauth_* values are signed. */
    private function oauth(string $method, string $url, array $c): string
    {
        $oauth = [
            'oauth_consumer_key' => $c['consumer_key'],
            'oauth_nonce' => bin2hex(random_bytes(16)),
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_timestamp' => (string) time(),
            'oauth_token' => $c['access_token'],
            'oauth_version' => '1.0',
        ];

        ksort($oauth);
        $pairs = [];
        foreach ($oauth as $k => $v) {
            $pairs[] = rawurlencode($k).'='.rawurlencode($v);
        }

        $base = strtoupper($method).'&'.rawurlencode($url).'&'.rawurlencode(implode('&', $pairs));
        $key = rawurlencode($c['consumer_secret']).'&'.rawurlencode($c['access_secret']);
        $oauth['oauth_signature'] = base64_encode(hash_hmac('sha1', $base, $key, true));

        $header = [];
        foreach ($oauth as $k => $v) {
            $header[] = rawurlencode($k).'="'.rawurlencode($v).'"';
        }

        return 'OAuth '.implode(', ', $header);
    }
}
