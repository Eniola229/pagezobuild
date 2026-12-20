<?php

namespace App\Services\Tracking;

use App\Jobs\SendTrackingEvent;
use App\Models\Setting;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\Consent;
use Illuminate\Support\Str;

class TrackingManager
{
    /** @return array<string, TrackingDriver> */
    public function drivers(): array
    {
        return ['meta' => new MetaDriver(), 'tiktok' => new TikTokDriver(), 'x' => new XDriver()];
    }

    public function driver(string $platform): TrackingDriver
    {
        return $this->drivers()[$platform];
    }

    public function serviceOn(string $platform): bool
    {
        return $this->driver($platform)->configured() && Setting::bool("tracking.$platform.enabled", false);
    }

    public function eventOn(string $platform, string $event): bool
    {
        return Setting::bool("tracking.$platform.event.$event", true);
    }

    /** Platform event name for the browser pixel, or null if this platform skips it. */
    public function eventName(string $platform, string $event): ?string
    {
        return config("tracking.events.$event.$platform");
    }

    /**
     * Records an important event once, and sends it from the server to every switched-on platform.
     * The same id goes to the browser pixel, so each platform removes the duplicate.
     * $ctx: value_cents, currency, order_id, browser (true when called inside the visitor's own request)
     */
    public function track(string $event, ?User $user = null, array $ctx = []): ?string
    {
        $def = config("tracking.events.$event");
        if (! $def) {
            return null;
        }

        $browser = (bool) ($ctx['browser'] ?? false);
        $eventId = (string) Str::uuid();

        if (! $this->consent($user, $browser)) {
            return $eventId;
        }

        if ($browser && app()->bound('session') && request()->hasSession()) {
            session()->push('track_events', [
                'event' => $event, 'id' => $eventId, 'value' => isset($ctx['value_cents']) ? $ctx['value_cents'] / 100 : null,
                'currency' => $ctx['currency'] ?? 'USD',
            ]);
        }

        if (! $def['server']) {
            return $eventId;
        }

        $payload = $this->payload($event, $user, $ctx, $browser);

        foreach (array_keys($this->drivers()) as $platform) {
            $name = $def[$platform] ?? null;
            if (! $name || ! $this->serviceOn($platform) || ! $this->eventOn($platform, $event)) {
                continue;
            }

            $row = TrackingEvent::create([
                'user_id' => $user?->id, 'internal_event' => $event, 'platform' => $platform, 'event_id' => $eventId,
                'payload' => $payload + ['name' => $platform === 'x' ? $name : $name, 'x_event_id' => $platform === 'x' ? $name : null],
                'payload_hash' => hash('sha256', json_encode($payload)), 'status' => 'pending',
            ]);

            // For X the "name" is the X event id from Events Manager; Meta and TikTok use their standard names.
            SendTrackingEvent::dispatch($row->id);
        }

        return $eventId;
    }

    private function consent(?User $user, bool $browser): bool
    {
        $cookie = $browser ? Consent::read() : null;

        return $cookie !== null ? $cookie['marketing'] : (bool) $user?->tracking_consent;
    }

    private function payload(string $event, ?User $user, array $ctx, bool $browser): array
    {
        $r = $browser ? request() : null;
        $stored = $user?->tracking_ids ?? [];

        $userData = array_filter([
            'email_hash' => $user ? hash('sha256', strtolower(trim($user->email))) : null,
            'external_id' => $user ? hash('sha256', $user->id) : null,
            'ip' => $r?->ip() ?? ($stored['ip'] ?? null),
            'ua' => $r ? substr((string) $r->userAgent(), 0, 255) : ($stored['ua'] ?? null),
            'fbp' => $r?->cookie('_fbp') ?? ($stored['fbp'] ?? null),
            'fbc' => $r?->cookie('_fbc') ?? ($stored['fbc'] ?? null),
            'ttclid' => $r?->cookie('pz_ttclid') ?? ($stored['ttclid'] ?? null),
            'ttp' => $r?->cookie('_ttp') ?? ($stored['ttp'] ?? null),
            'twclid' => $r?->cookie('pz_twclid') ?? ($stored['twclid'] ?? null),
        ]);

        return array_filter([
            'time' => time(),
            'url' => $r ? $r->fullUrl() : \App\Support\Hosts::primaryUrl('app/billing'),
            'value' => isset($ctx['value_cents']) ? round($ctx['value_cents'] / 100, 2) : null,
            'currency' => $ctx['currency'] ?? 'USD',
            'order_id' => $ctx['order_id'] ?? null,
            'user' => $userData,
        ], fn ($v) => $v !== null);
    }

    /** Remember the visitor's ad click ids on their account, so renewals can be matched later. */
    public function rememberIds(User $user, \Illuminate\Http\Request $request): void
    {
        $ids = array_filter([
            'ip' => $request->ip(), 'ua' => substr((string) $request->userAgent(), 0, 255),
            'fbp' => $request->cookie('_fbp'), 'fbc' => $request->cookie('_fbc'),
            'ttclid' => $request->cookie('pz_ttclid'), 'ttp' => $request->cookie('_ttp'), 'twclid' => $request->cookie('pz_twclid'),
        ]);

        $user->forceFill(['tracking_ids' => $ids, 'tracking_consent' => Consent::marketing($request)])->save();
    }
}
