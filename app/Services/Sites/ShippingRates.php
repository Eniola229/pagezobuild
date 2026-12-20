<?php

namespace App\Services\Sites;

use App\Models\Site;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Carrier shipping through the seller's own Shipbubble account (the spec says
 * sellers own their shipping accounts). Validates addresses, fetches live
 * courier rates, and always falls back to the site's flat delivery zones when
 * Shipbubble is not connected or fails.
 *
 * API docs: https://docs.shipbubble.com - auth is "Authorization: Bearer {key}"
 * on https://api.shipbubble.com/v1/ (sandbox keys start with sb_sandbox).
 */
class ShippingRates
{
    private const BASE = 'https://api.shipbubble.com/v1/';

    /** True when the seller connected a key AND saved a verified pickup address. */
    public function connected(Site $site): bool
    {
        return SellerKeys::get($site, 'shipbubble_key') !== null
            && (string) $site->setting('pickup_address_code') !== '';
    }

    /** Validate a delivery or pickup address. Returns the API data array, which carries address_code. */
    public function validateAddress(Site $site, array $a): array
    {
        $key = SellerKeys::get($site, 'shipbubble_key');
        if (! $key) {
            throw new \RuntimeException('Connect your Shipbubble key in Store setup first.');
        }

        $response = Http::withToken($key)->asJson()->post(self::BASE.'shipping/address/validate', [
            'name' => mb_substr(trim((string) ($a['name'] ?? '')), 0, 190),
            'email' => mb_substr(trim((string) ($a['email'] ?? '')), 0, 190),
            'phone' => mb_substr(trim((string) ($a['phone'] ?? '')), 0, 40),
            'address' => mb_substr(trim((string) ($a['address'] ?? '')), 0, 500),
        ]);

        $payload = $response->json();
        if (! $response->successful() || ($payload['status'] ?? '') !== 'success' || empty($payload['data']['address_code'])) {
            Log::warning('Shipbubble address validate failed', ['site' => $site->slug, 'message' => $payload['message'] ?? $response->status()]);
            throw new \RuntimeException('We could not verify that address. Include the street, area, city and state.');
        }

        return $payload['data'];
    }

    /** Shipbubble package categories (for the seller's setup dropdown), cached for a day. */
    public function categories(Site $site): array
    {
        $key = SellerKeys::get($site, 'shipbubble_key');
        if (! $key) {
            return [];
        }

        return Cache::remember('shipbubble.categories', 86400, function () use ($key) {
            $payload = Http::withToken($key)->get(self::BASE.'shipping/labels/categories')->json();

            return (($payload['status'] ?? '') === 'success' ? $payload['data'] : []) ?: [];
        });
    }

    /**
     * Live courier options for one delivery address:
     * ['options' => [...], 'address_code' => ?int, 'formatted_address' => ?string]
     * where each option is ['id' => 'sb:{service_code}', 'name', 'fee_minor', 'eta'].
     * Validated addresses and quotes are cached so a busy product page stays fast.
     */
    public function quote(Site $site, array $buyer, array $package): array
    {
        if (! $this->connected($site)) {
            return ['options' => [], 'address_code' => null, 'formatted_address' => null];
        }

        $key = SellerKeys::get($site, 'shipbubble_key');
        $addrKey = 'shipbubble.addr.'.md5(json_encode([$buyer['name'] ?? '', $buyer['phone'] ?? '', $buyer['address'] ?? '']));
        $quoteKey = 'shipbubble.quote.'.md5(json_encode([$site->id, $addrKey, $package]));
        if ($cached = Cache::get($quoteKey)) {
            return $cached;
        }

        try {
            $to = Cache::remember($addrKey, 86400, fn () => $this->validateAddress($site, $buyer));

            $response = Http::withToken($key)->asJson()->post(self::BASE.'shipping/fetch_rates', [
                // Their docs spell the receiver field "reciever_address_code".
                'sender_address_code' => (int) $site->setting('pickup_address_code'),
                'reciever_address_code' => (int) $to['address_code'],
                'pickup_date' => now()->addDay()->format('Y-m-d'), // docs: max 7 days ahead
                'category_id' => (int) $site->setting('pickup_category_id'),
                'package_items' => [[
                    'name' => mb_substr((string) ($package['name'] ?? 'Store order'), 0, 80),
                    'description' => mb_substr((string) ($package['description'] ?? 'Store order'), 0, 120),
                    'unit_weight' => (string) number_format(max(0.01, (float) ($package['weight_kg'] ?? 0.5)), 3), // KG
                    'unit_amount' => (string) (int) round(((int) ($package['amount_minor'] ?? 0)) / 100),
                    'quantity' => '1',
                ]],
                'package_dimension' => [
                    'length' => (int) ($package['length_cm'] ?? 20),
                    'width' => (int) ($package['width_cm'] ?? 20),
                    'height' => (int) ($package['height_cm'] ?? 15),
                ],
            ]);

            $payload = $response->json();
            if (($payload['status'] ?? '') !== 'success') {
                throw new \RuntimeException((string) ($payload['message'] ?? 'rates request failed'));
            }

            $options = [];
            foreach ((array) ($payload['data']['couriers'] ?? []) as $c) {
                $amount = (float) ($c['rate_card_amount'] ?? $c['total'] ?? 0);
                if ($amount <= 0 || empty($c['service_code'])) {
                    continue;
                }
                $options[] = [
                    'id' => 'sb:'.$c['service_code'],
                    'name' => trim(($c['courier_name'] ?? 'Courier').' '.($c['service_code'] ?? '')),
                    'fee_minor' => (int) round($amount * 100),
                    'eta' => (string) ($c['delivery_eta_time'] ?? ''),
                ];
            }

            $result = [
                'options' => $options,
                'address_code' => (string) $to['address_code'],
                'formatted_address' => (string) ($to['formatted_address'] ?? ''),
            ];
            Cache::put($quoteKey, $result, 900);

            return $result;
        } catch (\Throwable $e) {
            Log::warning('Shipbubble quote failed', ['site' => $site->slug, 'error' => $e->getMessage()]);

            return ['options' => [], 'address_code' => null, 'formatted_address' => null]; // zones remain the fallback
        }
    }
}
