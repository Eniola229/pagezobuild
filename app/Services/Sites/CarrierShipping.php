<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Models\StoreOrder;
use App\Services\R2Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Buy a label and track a parcel on the seller's OWN DHL Express or FedEx account.
 * Built from the public MyDHL and FedEx REST docs; run one sandbox shipment per carrier before going live.
 * The order must have been placed with a "dhl:" or "fx:" delivery option, so country, city and postcode are on it.
 */
class CarrierShipping
{
    /** @return array{ok:bool, reason?:string, tracking?:string} */
    public function createLabel(Site $site, StoreOrder $order): array
    {
        $carrier = str_starts_with((string) $order->shipping_carrier, 'DHL') ? 'dhl' : (str_starts_with((string) $order->shipping_carrier, 'FedEx') ? 'fedex' : null);
        if (! $carrier) {
            return ['ok' => false, 'reason' => 'This order was not placed with a DHL or FedEx delivery option.'];
        }
        if (! $order->isPaid() && $order->status !== 'fulfilled') {
            return ['ok' => false, 'reason' => 'Wait until the order is paid before buying a label.'];
        }
        if (! $order->shipping_country || ! $order->shipping_city) {
            return ['ok' => false, 'reason' => 'This order has no structured delivery address (country, city, postcode).'];
        }
        foreach (['pickup_name', 'pickup_phone', 'pickup_address', 'origin_country', 'origin_city', 'origin_postcode'] as $k) {
            if (! $site->setting($k)) {
                return ['ok' => false, 'reason' => 'Fill in your ship-from details in Store setup first ('.str_replace('_', ' ', $k).' is empty).'];
            }
        }

        $result = $carrier === 'dhl' ? $this->dhl($site, $order) : $this->fedex($site, $order);
        if (! ($result['ok'] ?? false)) {
            return $result;
        }

        $key = null;
        if (! empty($result['pdf']) && app(R2Storage::class)->configured()) {
            $key = 'sites/'.$site->id.'/labels/'.$order->id.'.pdf';
            app(R2Storage::class)->put($key, base64_decode($result['pdf']), 'application/pdf');
        }
        $order->forceFill([
            'tracking_number' => $result['tracking'], 'tracking_carrier' => $carrier, 'tracking_status' => 'Label created',
            'label_key' => $key, 'tracking_checked_at' => now(),
        ])->save();

        return ['ok' => true, 'tracking' => $result['tracking']];
    }

    private function from(Site $site): array
    {
        return [
            'name' => (string) $site->setting('pickup_name'), 'phone' => (string) $site->setting('pickup_phone'), 'email' => (string) ($site->setting('pickup_email') ?: $site->user?->email),
            'address' => (string) $site->setting('pickup_address'), 'city' => (string) $site->setting('origin_city'),
            'postcode' => (string) $site->setting('origin_postcode'), 'country' => strtoupper((string) $site->setting('origin_country')),
        ];
    }

    private function to(StoreOrder $o): array
    {
        $street = trim(explode(',', (string) $o->shipping_address)[0]) ?: (string) $o->shipping_address;

        return [
            'name' => (string) $o->customer_name, 'phone' => (string) ($o->customer_phone ?: '0000000000'), 'email' => (string) $o->customer_email,
            'address' => $street, 'city' => (string) $o->shipping_city, 'postcode' => (string) $o->shipping_postcode, 'country' => strtoupper((string) $o->shipping_country),
        ];
    }

    private function pkg(Site $site): array
    {
        return [
            'weight' => max(0.1, (float) ($site->setting('package_weight_kg') ?: 0.5)), 'length' => (int) ($site->setting('package_length_cm') ?: 20),
            'width' => (int) ($site->setting('package_width_cm') ?: 20), 'height' => (int) ($site->setting('package_height_cm') ?: 15),
        ];
    }

    private function dhl(Site $site, StoreOrder $o): array
    {
        $base = SellerKeys::get($site, 'dhl_sandbox') ? 'https://express.api.dhl.com/mydhlapi/test' : 'https://express.api.dhl.com/mydhlapi';
        $f = $this->from($site);
        $t = $this->to($o);
        $p = $this->pkg($site);
        $intl = $f['country'] !== $t['country'];
        $total = round($o->subtotal_minor / 100, 2);
        $items = collect((array) $o->items);

        $body = [
            'plannedShippingDateAndTime' => now()->addDay()->setTime(12, 0)->format('Y-m-d\TH:i:s').' GMT+00:00',
            'pickup' => ['isRequested' => false],
            'productCode' => $this->dhlCodeFromOrder($o),
            'accounts' => [['typeCode' => 'shipper', 'number' => SellerKeys::get($site, 'dhl_account')]],
            'customerDetails' => [
                'shipperDetails' => [
                    'postalAddress' => ['postalCode' => $f['postcode'], 'cityName' => $f['city'], 'countryCode' => $f['country'], 'addressLine1' => $f['address']],
                    'contactInformation' => ['email' => $f['email'], 'phone' => $f['phone'], 'companyName' => $site->name, 'fullName' => $f['name']],
                ],
                'receiverDetails' => [
                    'postalAddress' => ['postalCode' => $t['postcode'], 'cityName' => $t['city'], 'countryCode' => $t['country'], 'addressLine1' => $t['address']],
                    'contactInformation' => ['email' => $t['email'] ?: $f['email'], 'phone' => $t['phone'], 'companyName' => $t['name'], 'fullName' => $t['name']],
                ],
            ],
            'content' => [
                'packages' => [['weight' => $p['weight'], 'dimensions' => ['length' => $p['length'], 'width' => $p['width'], 'height' => $p['height']]]],
                'isCustomsDeclarable' => $intl,
                'declaredValue' => $total,
                'declaredValueCurrency' => strtoupper($o->currency),
                'description' => mb_substr($items->pluck('name')->implode(', ') ?: 'Goods', 0, 70),
                'incoterm' => 'DAP',
                'unitOfMeasurement' => 'metric',
            ],
            'outputImageProperties' => ['printerDPI' => 300, 'encodingFormat' => 'pdf', 'imageOptions' => [['typeCode' => 'label', 'templateName' => 'ECOM26_84_001']]],
        ];
        if ($intl) {
            $body['content']['exportDeclaration'] = [
                'lineItems' => $items->values()->map(fn ($i, $n) => [
                    'number' => $n + 1, 'description' => mb_substr((string) $i['name'], 0, 70), 'price' => round(((int) $i['price_minor']) / 100, 2),
                    'quantity' => ['value' => (int) ($i['qty'] ?? 1), 'unitOfMeasurement' => 'PCS'], 'manufacturerCountry' => $f['country'],
                    'weight' => ['netValue' => $p['weight'], 'grossValue' => $p['weight']],
                ])->all(),
                'invoice' => ['number' => $o->reference(), 'date' => now()->format('Y-m-d')],
            ];
        }

        try {
            $r = Http::withBasicAuth((string) SellerKeys::get($site, 'dhl_api_key'), (string) SellerKeys::get($site, 'dhl_api_secret'))
                ->acceptJson()->asJson()->timeout(40)->post($base.'/shipments', $body);
        } catch (\Throwable $e) {
            return ['ok' => false, 'reason' => 'Could not reach DHL. Try again in a minute.'];
        }
        if ($r->failed() || ! $r->json('shipmentTrackingNumber')) {
            Log::warning('DHL label failed', ['site' => $site->slug, 'status' => $r->status(), 'body' => mb_substr($r->body(), 0, 400)]);

            return ['ok' => false, 'reason' => 'DHL said: '.($r->json('detail') ?: $r->json('title') ?: 'request refused').'.'];
        }
        $label = collect($r->json('documents', []))->firstWhere('typeCode', 'label');

        return ['ok' => true, 'tracking' => (string) $r->json('shipmentTrackingNumber'), 'pdf' => $label['content'] ?? null];
    }

    /** The DHL product code was stored nowhere else, so quote again and pick the option the buyer paid for. */
    private function dhlCodeFromOrder(StoreOrder $o): string
    {
        $site = $o->site;
        $options = app(CarrierRates::class)->quote($site, ['country' => (string) $o->shipping_country, 'city' => (string) $o->shipping_city, 'postcode' => (string) $o->shipping_postcode], [
            'weight_kg' => (float) ($site->setting('package_weight_kg') ?: 0.5), 'length_cm' => (int) ($site->setting('package_length_cm') ?: 20),
            'width_cm' => (int) ($site->setting('package_width_cm') ?: 20), 'height_cm' => (int) ($site->setting('package_height_cm') ?: 15),
        ]);
        $name = (string) $o->shipping_carrier;
        $match = collect($options)->first(fn ($x) => str_starts_with($x['id'], 'dhl:') && $x['name'] === $name);

        return $match ? substr($match['id'], 4) : 'P'; // P = Express Worldwide (non-document) as a safe default
    }

    private function fedex(Site $site, StoreOrder $o): array
    {
        $host = SellerKeys::get($site, 'fedex_sandbox') ? 'https://apis-sandbox.fedex.com' : 'https://apis.fedex.com';
        $f = $this->from($site);
        $t = $this->to($o);
        $p = $this->pkg($site);
        $intl = $f['country'] !== $t['country'];
        $items = collect((array) $o->items);

        $service = $this->fedexServiceFromOrder($o);

        $shipment = [
            'shipDatestamp' => now()->addDay()->format('Y-m-d'),
            'serviceType' => $service,
            'packagingType' => 'YOUR_PACKAGING',
            'pickupType' => 'DROPOFF_AT_FEDEX_LOCATION',
            'shippingChargesPayment' => ['paymentType' => 'SENDER', 'payor' => ['responsibleParty' => ['accountNumber' => ['value' => SellerKeys::get($site, 'fedex_account')]]]],
            'shipper' => ['contact' => ['personName' => $f['name'], 'phoneNumber' => $f['phone'], 'companyName' => $site->name], 'address' => ['streetLines' => [$f['address']], 'city' => $f['city'], 'postalCode' => $f['postcode'], 'countryCode' => $f['country']]],
            'recipients' => [['contact' => ['personName' => $t['name'], 'phoneNumber' => $t['phone']], 'address' => ['streetLines' => [$t['address']], 'city' => $t['city'], 'postalCode' => $t['postcode'], 'countryCode' => $t['country']]]],
            'labelSpecification' => ['imageType' => 'PDF', 'labelStockType' => 'PAPER_85X11_TOP_HALF_LABEL'],
            'requestedPackageLineItems' => [[
                'weight' => ['units' => 'KG', 'value' => $p['weight']],
                'dimensions' => ['length' => $p['length'], 'width' => $p['width'], 'height' => $p['height'], 'units' => 'CM'],
            ]],
        ];
        if ($intl) {
            $shipment['customsClearanceDetail'] = [
                'dutiesPayment' => ['paymentType' => 'RECIPIENT'],
                'isDocumentOnly' => false,
                'totalCustomsValue' => ['amount' => round($o->subtotal_minor / 100, 2), 'currency' => strtoupper($o->currency)],
                'commodities' => $items->values()->map(fn ($i) => [
                    'description' => mb_substr((string) $i['name'], 0, 70), 'countryOfManufacture' => $f['country'], 'quantity' => (int) ($i['qty'] ?? 1), 'quantityUnits' => 'PCS',
                    'unitPrice' => ['amount' => round(((int) $i['price_minor']) / 100, 2), 'currency' => strtoupper($o->currency)],
                    'customsValue' => ['amount' => round(((int) $i['price_minor']) * (int) ($i['qty'] ?? 1) / 100, 2), 'currency' => strtoupper($o->currency)],
                    'weight' => ['units' => 'KG', 'value' => $p['weight']],
                ])->all(),
            ];
        }

        try {
            $token = (string) Http::asForm()->timeout(20)->post($host.'/oauth/token', [
                'grant_type' => 'client_credentials', 'client_id' => SellerKeys::get($site, 'fedex_client_id'), 'client_secret' => SellerKeys::get($site, 'fedex_client_secret'),
            ])->json('access_token');
            $r = Http::withToken($token)->acceptJson()->asJson()->timeout(40)->post($host.'/ship/v1/shipments', [
                'labelResponseOptions' => 'LABEL',
                'accountNumber' => ['value' => SellerKeys::get($site, 'fedex_account')],
                'requestedShipment' => $shipment,
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'reason' => 'Could not reach FedEx. Try again in a minute.'];
        }
        $ship = $r->json('output.transactionShipments.0');
        if ($r->failed() || ! $ship) {
            Log::warning('FedEx label failed', ['site' => $site->slug, 'status' => $r->status(), 'body' => mb_substr($r->body(), 0, 400)]);

            return ['ok' => false, 'reason' => 'FedEx said: '.($r->json('errors.0.message') ?: 'request refused').'.'];
        }

        return ['ok' => true, 'tracking' => (string) ($ship['masterTrackingNumber'] ?? ''), 'pdf' => $ship['pieceResponses'][0]['packageDocuments'][0]['encodedLabel'] ?? null];
    }

    private function fedexServiceFromOrder(StoreOrder $o): string
    {
        $site = $o->site;
        $options = app(CarrierRates::class)->quote($site, ['country' => (string) $o->shipping_country, 'city' => (string) $o->shipping_city, 'postcode' => (string) $o->shipping_postcode], [
            'weight_kg' => (float) ($site->setting('package_weight_kg') ?: 0.5), 'length_cm' => (int) ($site->setting('package_length_cm') ?: 20),
            'width_cm' => (int) ($site->setting('package_width_cm') ?: 20), 'height_cm' => (int) ($site->setting('package_height_cm') ?: 15),
        ]);
        $match = collect($options)->first(fn ($x) => str_starts_with($x['id'], 'fx:') && $x['name'] === (string) $o->shipping_carrier);

        return $match ? substr($match['id'], 3) : 'INTERNATIONAL_PRIORITY';
    }

    /** Latest status line for the order's tracking number (cached ten minutes). */
    public function refreshTracking(Site $site, StoreOrder $order): ?string
    {
        if (! $order->tracking_number || ! in_array($order->tracking_carrier, ['dhl', 'fedex'], true)) {
            return null;
        }
        $n = $order->tracking_number;

        $status = Cache::remember('track.'.$order->tracking_carrier.'.'.$n, 600, function () use ($site, $order, $n) {
            try {
                if ($order->tracking_carrier === 'dhl') {
                    $base = SellerKeys::get($site, 'dhl_sandbox') ? 'https://express.api.dhl.com/mydhlapi/test' : 'https://express.api.dhl.com/mydhlapi';
                    $j = Http::withBasicAuth((string) SellerKeys::get($site, 'dhl_api_key'), (string) SellerKeys::get($site, 'dhl_api_secret'))
                        ->acceptJson()->timeout(25)->get($base.'/shipments/'.rawurlencode($n).'/tracking', ['trackingView' => 'last-checkpoint', 'levelOfDetail' => 'shipment'])->json();
                    $e = $j['shipments'][0]['events'][0] ?? null;

                    return $e ? trim(($e['description'] ?? '').' '.($e['serviceArea'][0]['description'] ?? '')) : null;
                }
                $host = SellerKeys::get($site, 'fedex_sandbox') ? 'https://apis-sandbox.fedex.com' : 'https://apis.fedex.com';
                $token = (string) Http::asForm()->timeout(20)->post($host.'/oauth/token', [
                    'grant_type' => 'client_credentials', 'client_id' => SellerKeys::get($site, 'fedex_client_id'), 'client_secret' => SellerKeys::get($site, 'fedex_client_secret'),
                ])->json('access_token');
                $j = Http::withToken($token)->acceptJson()->asJson()->timeout(25)->post($host.'/track/v1/trackingnumbers', [
                    'includeDetailedScans' => false, 'trackingInfo' => [['trackingNumberInfo' => ['trackingNumber' => $n]]],
                ])->json();

                return $j['output']['completeTrackResults'][0]['trackResults'][0]['latestStatusDetail']['description'] ?? null;
            } catch (\Throwable) {
                return null;
            }
        });

        if ($status && $status !== $order->tracking_status) {
            $order->forceFill(['tracking_status' => mb_substr($status, 0, 190), 'tracking_checked_at' => now()])->save();
        }

        return $status;
    }

    public static function trackingUrl(?string $carrier, ?string $number): ?string
    {
        if (! $number) {
            return null;
        }

        return match ($carrier) {
            'dhl' => 'https://www.dhl.com/global-en/home/tracking.html?tracking-id='.rawurlencode($number),
            'fedex' => 'https://www.fedex.com/fedextrack/?trknbr='.rawurlencode($number),
            default => null,
        };
    }
}
