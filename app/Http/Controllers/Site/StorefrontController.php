<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\StoreOrder;
use App\Services\Sites\CheckoutService;
use App\Services\Sites\ShippingRates;
use App\Services\Sites\StoreOrderService;
use App\Support\SiteMoney;
use App\Support\SiteResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * The buyer-facing endpoints a published site calls (site-store.js):
 * bootstrap data, live products, checkout, and the payment provider
 * callback + webhook. Everything is scoped to the site on the host.
 */
class StorefrontController extends Controller
{
    public function bootstrap(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('store') && \App\Support\Feature::enabled('store', $site->user), 404);

        $products = $site->storeProducts()->with('variants')->where('active', true)->orderBy('sort_order')->get();

        return response()->json([
            'symbol' => SiteMoney::symbol(\App\Support\SiteMoney::siteCurrency($site)) ?: 'N',
            'can_pay' => \App\Services\Sites\SellerKeys::provider($site) !== null,
            'wa' => $site->whatsappNumber() ?: '',
            'shipbubble' => app(ShippingRates::class)->connected($site),
            'carriers' => app(\App\Services\Sites\CarrierRates::class)->connected($site),
            'default_country' => strtoupper((string) $site->setting('origin_country')),
            'products' => $products->map(fn ($p) => $this->productArray($p))->all(),
            'zones' => $site->deliveryZones()->where('active', true)->orderBy('sort_order')->get()
                ->map(fn ($z) => ['id' => $z->id, 'name' => $z->name, 'fee_minor' => $z->fee_minor])->all(),
        ])->withHeaders(['Cache-Control' => 'no-store']);
    }

    public function products(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('store') && \App\Support\Feature::enabled('store', $site->user), 404);

        $limit = min(48, max(1, (int) $request->query('limit', 12)));
        $products = $site->storeProducts()->with('variants')->where('active', true)->orderBy('sort_order')->limit($limit)->get();

        return response()->json(['items' => $products->map(fn ($p) => $this->productArray($p))->all()])
            ->withHeaders(['Cache-Control' => 'no-store']);
    }

    /** Start checkout: creates the order, then hands over to the provider (or bank/WhatsApp instructions). */
    public function checkout(Request $request, StoreOrderService $orders, CheckoutService $checkout)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('store') && \App\Support\Feature::enabled('store', $site->user), 404);

        $data = $request->validate([
            'product_id' => ['required', 'string'],
            'options' => ['nullable', 'array', 'max:6'],
            'variant_id' => ['nullable', 'string'],
            'shipping_method' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'dest_country' => ['nullable', 'string', 'size:2'],
            'dest_city' => ['nullable', 'string', 'max:120'],
            'dest_postcode' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'zone_id' => ['nullable', 'string'],
            'code' => ['nullable', 'string', 'max:60'],
        ]);

        $provider = \App\Services\Sites\SellerKeys::provider($site);
        $method = $provider ? 'online' : ($site->whatsappNumber() ? 'whatsapp' : 'ondelivery');
        $data['method'] = $method;

        try {
            $order = $orders->place($site, $data);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($method === 'online') {
            $start = $checkout->start($site, $order);
            if ($start['ok'] ?? false) {
                return response()->json(['number' => $order->reference(), 'redirect' => $start['redirect']]);
            }

            return response()->json(['message' => $start['reason'] ?? 'Payment could not start.'], 502);
        }

        // Bank / on delivery: order is pending; the seller confirms and the buyer gets a WhatsApp confirmation link.
        return response()->json([
            'number' => $order->reference(),
            'instructions' => $method === 'whatsapp'
                ? 'Send the order details to the shop on WhatsApp to arrange payment and delivery.'
                : 'The shop will contact you to arrange payment and delivery.',
        ]);
    }

    /** Provider redirects the buyer back here after paying. */
    public function payCallback(Request $request, StoreOrderService $orders, CheckoutService $checkout)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site, 404);

        $ref = (string) ($request->query('reference') ?: $request->query('tx_ref', ''));
        $provider = $request->query('reference') ? 'paystack' : 'flutterwave';
        $paid = false;
        $verifyId = null; // what the provider needs to look the payment up (defaults to the order reference)

        foreach (['stripe_ref' => 'stripe', 'bachs_ref' => 'bachs', 'pp_ref' => 'paypal', 'mn_ref' => 'moniepoint'] as $param => $name) {
            if ($request->query($param)) {
                $provider = $name;
                $ref = (string) $request->query($param);
            }
        }

        if ($ref !== '' && ! $request->query('cancelled') && in_array($provider, \App\Services\Sites\SellerKeys::connected($site), true)) {
            $order = StoreOrder::where('site_id', $site->id)->where('payment_ref', $ref)->first()
                ?? StoreOrder::where('site_id', $site->id)->get()->first(fn ($o) => $o->reference() === $ref);

            $verifyId = match ($provider) {
                'stripe' => (string) $request->query('session_id', ''),
                'bachs' => (string) ($order?->payment_ref ?? ''),
                'paypal' => (string) $request->query('token', ''),
                default => $ref,
            };

            $result = $verifyId !== '' ? $checkout->verify($site, $provider, $verifyId) : ['paid' => false];
            // Providers that echo our order reference must echo the right one (stops paying order A to unlock order B).
            if (($result['paid'] ?? false) && ! in_array($provider, ['paystack', 'flutterwave', 'moniepoint'], true) && ($result['ref'] ?? '') !== $ref) {
                $result = ['paid' => false];
            }
            if ($order && ($result['paid'] ?? false)) {
                $orders->markPaid($order, $provider, $ref);
                $paid = true;
            }
        }

        $body = $paid
            ? '<h1>Payment received</h1><p>Thank you. A confirmation is on its way to your email.</p>'
            : '<h1>Payment not completed</h1><p>If you were charged, the shop will confirm your order shortly. You can also message the shop on WhatsApp.</p>';

        return response(self::thankShell($site, $paid ? 'Paid' : 'Almost there', $body), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /** Provider webhooks: the authoritative "money arrived" signal. */
    public function payWebhook(Request $request, StoreOrderService $orders, CheckoutService $checkout, string $provider)
    {
        abort_unless(in_array($provider, ['paystack', 'flutterwave', 'stripe', 'bachs', 'paypal', 'moniepoint'], true), 404);

        $raw = $request->getContent();
        $signature = match ($provider) {
            'paystack' => $request->header('x-paystack-signature'),
            'flutterwave' => $request->header('verif-hash'),
            'stripe' => $request->header('Stripe-Signature'),
            'bachs' => $request->header('X-Bachs-Signature-V2'),
            'moniepoint' => $request->header('monnify-signature'),
            default => 'n/a', // PayPal is verified with its own headers below
        };
        $payload = json_decode($raw, true);
        $ref = null;

        if ($provider === 'stripe') {
            if (($payload['type'] ?? '') !== 'checkout.session.completed' || ($payload['data']['object']['payment_status'] ?? '') !== 'paid') {
                return response('ignored');
            }
            $ref = $payload['data']['object']['client_reference_id'] ?? null;
        } elseif ($provider === 'bachs') {
            if (($payload['type'] ?? '') !== 'checkout.completed') {
                return response('ignored');
            }
            $ref = $payload['data']['reference'] ?? ($payload['data']['metadata']['pz_order'] ?? null);
        } elseif ($provider === 'paypal') {
            if (($payload['event_type'] ?? '') !== 'PAYMENT.CAPTURE.COMPLETED') {
                return response('ignored');
            }
            $ref = $payload['resource']['custom_id'] ?? null;
        } elseif ($provider === 'moniepoint') {
            if (($payload['eventType'] ?? '') !== 'SUCCESSFUL_TRANSACTION') {
                return response('ignored');
            }
            $ref = $payload['eventData']['paymentReference'] ?? null;
        } elseif ($provider === 'paystack') {
            $ref = $payload['data']['reference'] ?? null;
        } else {
            $ref = $payload['data']['tx_ref'] ?? ($payload['tx_ref'] ?? null);
        }

        // Find the site by order reference first (a webhook names no host).
        $order = null;
        if ($ref && preg_match('/^PZ-(\d+)-([0-9a-f]{8})$/i', $ref, $m)) {
            $order = \App\Models\StoreOrder::where('number', (int) $m[1])->whereRaw('SUBSTRING(id,1,8) = ?', [strtolower($m[2])])->first();
        }
        abort_unless($order, 200, 'Unknown reference');

        $site = $order->site;
        if (! $checkout->webhookValid($site, $provider, $raw, $signature, array_change_key_case(array_map(fn ($v) => $v[0] ?? '', $request->headers->all()), CASE_LOWER))) {
            Log::warning('Storefront webhook rejected', ['provider' => $provider, 'site' => $site->slug]);

            return response('invalid signature', 401);
        }

        $orders->markPaid($order, $provider, (string) $ref);

        return response('ok');
    }

    /** Live delivery options for a typed address: Shipbubble couriers + flat zones. */
    public function quoteShipping(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('store') && \App\Support\Feature::enabled('store', $site->user), 404);

        $data = $request->validate([
            'product_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:500'],
            'dest_country' => ['nullable', 'string', 'size:2'],
            'dest_city' => ['nullable', 'string', 'max:120'],
            'dest_postcode' => ['nullable', 'string', 'max:20'],
        ]);

        $product = $site->storeProducts()->where('id', $data['product_id'])->first();
        if (! $product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $quote = app(ShippingRates::class)->quote($site, [
            'name' => $data['name'], 'email' => (string) ($data['email'] ?? ''),
            'phone' => (string) ($data['phone'] ?? ''), 'address' => $data['address'],
        ], [
            'name' => $product->name, 'description' => mb_substr((string) ($product->description ?? ''), 0, 120),
            'amount_minor' => (int) $product->price_minor,
            'weight_kg' => (float) ($site->setting('package_weight_kg') ?: 0.5),
        ]);

        $carrierOptions = app(\App\Services\Sites\CarrierRates::class)->quote($site, [
            'country' => (string) ($data['dest_country'] ?? ''), 'city' => (string) ($data['dest_city'] ?? ''), 'postcode' => (string) ($data['dest_postcode'] ?? ''),
        ], ['weight_kg' => (float) ($site->setting('package_weight_kg') ?: 0.5), 'length_cm' => (int) ($site->setting('package_length_cm') ?: 20), 'width_cm' => (int) ($site->setting('package_width_cm') ?: 20), 'height_cm' => (int) ($site->setting('package_height_cm') ?: 15)]);

        $zones = $site->deliveryZones()->where('active', true)->get()
            ->map(fn ($z) => ['id' => 'zone:'.$z->id, 'name' => 'Delivery: '.$z->name, 'fee_minor' => (int) $z->fee_minor, 'eta' => ''])->all();

        return response()->json([
            'couriers' => array_merge($quote['options'], $carrierOptions),
            'zones' => $zones,
            'formatted_address' => $quote['formatted_address'],
        ])->withHeaders(['Cache-Control' => 'no-store']);
    }

    private function productArray($p): array
    {
        return [
            'id' => $p->id, 'name' => $p->name, 'description' => mb_substr((string) ($p->description ?? ''), 0, 200),
            'price_minor' => (int) $p->price_minor, 'compare_at_minor' => $p->compare_at_minor ? (int) $p->compare_at_minor : null,
            'image' => $p->imageUrl(),
            'images' => collect((array) ($p->images ?? []))->map(fn ($k) => rtrim((string) config('r2.public_url'), '/').'/'.$k)->values()->all(),
            'videos' => collect((array) ($p->videos ?? []))->map(fn ($k) => rtrim((string) config('r2.public_url'), '/').'/'.$k)->values()->all(),
            'sku' => $p->sku, 'options' => (array) ($p->options ?? []),
            'available' => $p->isAvailable(), 'digital' => (bool) $p->is_digital,
            'variants' => $p->relationLoaded('variants')
                ? $p->variants->filter(fn ($v) => $v->active)->values()->map(fn ($v) => [
                    'id' => $v->id, 'name' => $v->name, 'sku' => $v->sku,
                    'price_delta_minor' => (int) $v->price_delta_minor, 'stock' => $v->stock,
                    'available' => $v->isAvailable(),
                ])->all()
                : [],
        ];
    }

    private static function thankShell($site, string $title, string $body): string
    {
        return \App\Services\Sites\SiteRenderer::shell($site, $title, '', '<div class="pz-page pz-page-narrow">'.$body.'<p><a class="pb-btn" href="/">Back to '.e($site->name).'</a></p></div>', '', \App\Services\Sites\SiteRenderer::storeScript($site));
    }
}
