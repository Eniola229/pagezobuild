<?php

namespace App\Services\Sites;

use App\Models\Site;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Live rates from the seller's OWN DHL Express and FedEx accounts.
 * Option ids: "dhl:{productCode}" and "fx:{serviceType}", same shape as Shipbubble's "sb:{code}".
 * Needs a structured destination (country, city, postcode) and the shop's origin (Store setup).
 * Quoted in the carrier account's billing currency; keep that equal to the shop currency.
 */
class CarrierRates
{
    public function dhlConnected(Site $site): bool
    {
        return $this->origin($site) && SellerKeys::get($site, 'dhl_api_key') && SellerKeys::get($site, 'dhl_api_secret') && SellerKeys::get($site, 'dhl_account');
    }

    public function fedexConnected(Site $site): bool
    {
        return $this->origin($site) && SellerKeys::get($site, 'fedex_client_id') && SellerKeys::get($site, 'fedex_client_secret') && SellerKeys::get($site, 'fedex_account');
    }

    public function connected(Site $site): bool
    {
        return $this->dhlConnected($site) || $this->fedexConnected($site);
    }

    private function origin(Site $site): bool
    {
        return $site->setting('origin_country') && $site->setting('origin_postcode') && $site->setting('origin_city');
    }

    /**
     * @param  array{country:string, city:string, postcode:string}  $dest
     * @param  array{weight_kg?:float, length_cm?:int, width_cm?:int, height_cm?:int, amount_minor?:int}  $pkg
     * @return array<int, array{id:string, name:string, fee_minor:int, eta:string}>
     */
    public function quote(Site $site, array $dest, array $pkg): array
    {
        $dest['country'] = strtoupper(trim((string) ($dest['country'] ?? '')));
        if (! preg_match('/^[A-Z]{2}$/', $dest['country']) || trim((string) ($dest['city'] ?? '')) === '') {
            return [];
        }

        $cacheKey = 'carrier.quote.'.md5(json_encode([$site->id, $dest, $pkg]));
        if (($hit = Cache::get($cacheKey)) !== null) {
            return $hit;
        }

        $options = [];
        if ($this->dhlConnected($site)) {
            $options = array_merge($options, $this->dhl($site, $dest, $pkg));
        }
        if ($this->fedexConnected($site)) {
            $options = array_merge($options, $this->fedex($site, $dest, $pkg));
        }

        usort($options, fn ($a, $b) => $a['fee_minor'] <=> $b['fee_minor']);
        Cache::put($cacheKey, $options, 900);

        return $options;
    }

    private function dhl(Site $site, array $dest, array $pkg): array
    {
        $base = SellerKeys::get($site, 'dhl_sandbox') ? 'https://express.api.dhl.com/mydhlapi/test' : 'https://express.api.dhl.com/mydhlapi';
        $domestic = strtoupper((string) $site->setting('origin_country')) === $dest['country'];

        try {
            $r = Http::withBasicAuth((string) SellerKeys::get($site, 'dhl_api_key'), (string) SellerKeys::get($site, 'dhl_api_secret'))
                ->acceptJson()->timeout(25)->get($base.'/rates', [
                    'accountNumber' => SellerKeys::get($site, 'dhl_account'),
                    'originCountryCode' => strtoupper((string) $site->setting('origin_country')),
                    'originCityName' => (string) $site->setting('origin_city'),
                    'originPostalCode' => (string) $site->setting('origin_postcode'),
                    'destinationCountryCode' => $dest['country'],
                    'destinationCityName' => (string) $dest['city'],
                    'destinationPostalCode' => (string) ($dest['postcode'] ?? ''),
                    'weight' => max(0.1, (float) ($pkg['weight_kg'] ?? 0.5)),
                    'length' => (int) ($pkg['length_cm'] ?? 20), 'width' => (int) ($pkg['width_cm'] ?? 20), 'height' => (int) ($pkg['height_cm'] ?? 15),
                    'plannedShippingDate' => now()->addDay()->format('Y-m-d'),
                    'isCustomsDeclarable' => $domestic ? 'false' : 'true',
                    'unitOfMeasurement' => 'metric',
                ]);
        } catch (\Throwable $e) {
            Log::warning('DHL quote failed', ['site' => $site->slug, 'error' => $e->getMessage()]);

            return [];
        }

        if ($r->failed()) {
            Log::warning('DHL quote refused', ['site' => $site->slug, 'status' => $r->status(), 'body' => mb_substr($r->body(), 0, 300)]);

            return [];
        }

        $out = [];
        foreach ((array) $r->json('products', []) as $p) {
            $price = collect($p['totalPrice'] ?? [])->firstWhere('currencyType', 'BILLC') ?? ($p['totalPrice'][0] ?? null);
            if (! $price || (float) ($price['price'] ?? 0) <= 0 || empty($p['productCode'])) {
                continue;
            }
            $out[] = [
                'id' => 'dhl:'.$p['productCode'],
                'name' => 'DHL '.($p['productName'] ?? $p['productCode']),
                'fee_minor' => (int) round(((float) $price['price']) * 100),
                'eta' => isset($p['deliveryCapabilities']['estimatedDeliveryDateAndTime']) ? substr((string) $p['deliveryCapabilities']['estimatedDeliveryDateAndTime'], 0, 10) : '',
            ];
        }

        return $out;
    }

    private function fedex(Site $site, array $dest, array $pkg): array
    {
        $host = SellerKeys::get($site, 'fedex_sandbox') ? 'https://apis-sandbox.fedex.com' : 'https://apis.fedex.com';

        try {
            $token = Cache::remember('fedex.token.'.$site->id, 3000, function () use ($site, $host) {
                return (string) Http::asForm()->timeout(20)->post($host.'/oauth/token', [
                    'grant_type' => 'client_credentials',
                    'client_id' => SellerKeys::get($site, 'fedex_client_id'),
                    'client_secret' => SellerKeys::get($site, 'fedex_client_secret'),
                ])->json('access_token');
            });
            if ($token === '') {
                Cache::forget('fedex.token.'.$site->id);

                return [];
            }

            $r = Http::withToken($token)->acceptJson()->asJson()->timeout(25)->post($host.'/rate/v1/rates/quotes', [
                'accountNumber' => ['value' => SellerKeys::get($site, 'fedex_account')],
                'rateRequestControlParameters' => ['returnTransitTimes' => true],
                'requestedShipment' => [
                    'shipper' => ['address' => [
                        'city' => (string) $site->setting('origin_city'),
                        'postalCode' => (string) $site->setting('origin_postcode'),
                        'countryCode' => strtoupper((string) $site->setting('origin_country')),
                    ]],
                    'recipient' => ['address' => [
                        'city' => (string) $dest['city'],
                        'postalCode' => (string) ($dest['postcode'] ?? ''),
                        'countryCode' => $dest['country'],
                    ]],
                    'pickupType' => 'DROPOFF_AT_FEDEX_LOCATION',
                    'rateRequestType' => ['ACCOUNT'],
                    'requestedPackageLineItems' => [[
                        'weight' => ['units' => 'KG', 'value' => max(0.1, (float) ($pkg['weight_kg'] ?? 0.5))],
                        'dimensions' => ['length' => (int) ($pkg['length_cm'] ?? 20), 'width' => (int) ($pkg['width_cm'] ?? 20), 'height' => (int) ($pkg['height_cm'] ?? 15), 'units' => 'CM'],
                    ]],
                ],
            ]);
        } catch (\Throwable $e) {
            Log::warning('FedEx quote failed', ['site' => $site->slug, 'error' => $e->getMessage()]);

            return [];
        }

        if ($r->status() === 401) {
            Cache::forget('fedex.token.'.$site->id);
        }
        if ($r->failed()) {
            Log::warning('FedEx quote refused', ['site' => $site->slug, 'status' => $r->status(), 'body' => mb_substr($r->body(), 0, 300)]);

            return [];
        }

        $out = [];
        foreach ((array) $r->json('output.rateReplyDetails', []) as $d) {
            $detail = $d['ratedShipmentDetails'][0] ?? null;
            $amount = (float) ($detail['totalNetCharge'] ?? $detail['totalNetFedExCharge'] ?? 0);
            if ($amount <= 0 || empty($d['serviceType'])) {
                continue;
            }
            $out[] = [
                'id' => 'fx:'.$d['serviceType'],
                'name' => 'FedEx '.($d['serviceName'] ?? ucwords(strtolower(str_replace('_', ' ', $d['serviceType'])))),
                'fee_minor' => (int) round($amount * 100),
                'eta' => substr((string) ($d['commit']['dateDetail']['dayFormat'] ?? ''), 0, 10),
            ];
        }

        return $out;
    }
}
