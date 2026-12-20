<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Models\StoreOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Online checkout through the SELLER's own payment account (their money never
 * touches us). Two hosted-checkout providers, both one call to start and one
 * call to verify:
 *
 *   paystack    POST https://api.paystack.co/transaction/initialize -> authorization_url
 *               verify: GET /transaction/verify/:reference
 *   stripe      POST https://api.stripe.com/v1/checkout/sessions -> url; verify: GET /v1/checkout/sessions/:id (payment_status=paid)
 *   flutterwave POST https://api.flutterwave.com/v3/payments -> meta.authorization (link)
 *               verify: GET /v3/transactions/verify_by_reference?tx_ref=
 *
 * bank / ondelivery / whatsapp orders never go through here.
 */
class CheckoutService
{
    public function start(Site $site, StoreOrder $order): array
    {
        $provider = SellerKeys::provider($site);
        if (! $provider) {
            return ['ok' => false, 'reason' => 'The shop has no online payment connected yet. Choose bank transfer, pay on delivery or WhatsApp.'];
        }

        $callback = $this->callbackUrl($site);

        if ($provider === 'paystack') {
            $r = Http::withToken(SellerKeys::get($site, 'paystack_secret'))
                ->timeout(30)->post('https://api.paystack.co/transaction/initialize', [
                    'email' => $order->customer_email ?: 'buyer@example.com',
                    'amount' => $order->total_minor,
                    'currency' => $order->currency === 'NGN' ? 'NGN' : $order->currency,
                    'reference' => $order->reference(),
                    'callback_url' => $callback,
                    'metadata' => ['order_id' => $order->id, 'site' => $site->slug],
                ]);
            $j = $r->json();
            if (! ($j['status'] ?? false)) {
                Log::warning('Paystack init failed', ['site' => $site->slug, 'body' => mb_substr($r->body(), 0, 300)]);

                return ['ok' => false, 'reason' => 'Payment could not start: '.($j['message'] ?? 'provider error')];
            }

            return ['ok' => true, 'provider' => 'paystack', 'redirect' => $j['data']['authorization_url']];
        }

        if (in_array($provider, ['bachs', 'paypal', 'moniepoint'], true)) {
            return $this->{'start'.ucfirst($provider)}($site, $order, $callback);
        }

        if ($provider === 'stripe') {
            $r = Http::withToken(SellerKeys::get($site, 'stripe_secret'))->asForm()->timeout(30)
                ->post('https://api.stripe.com/v1/checkout/sessions', [
                    'mode' => 'payment',
                    'client_reference_id' => $order->reference(),
                    'customer_email' => $order->customer_email ?: null,
                    'success_url' => $callback.'?stripe_ref='.rawurlencode($order->reference()).'&session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => $callback.'?stripe_ref='.rawurlencode($order->reference()).'&cancelled=1',
                    'line_items' => [[
                        'quantity' => 1,
                        'price_data' => [
                            'currency' => strtolower($order->currency),
                            'unit_amount' => (int) $order->total_minor,
                            'product_data' => ['name' => $site->name.' order '.$order->reference()],
                        ],
                    ]],
                    'payment_intent_data' => ['metadata' => ['order_ref' => $order->reference()]],
                ]);
            $j = $r->json();
            if (empty($j['url'])) {
                Log::warning('Stripe init failed', ['site' => $site->slug, 'body' => mb_substr($r->body(), 0, 300)]);

                return ['ok' => false, 'reason' => 'Payment could not start: '.($j['error']['message'] ?? 'provider error')];
            }

            return ['ok' => true, 'provider' => 'stripe', 'redirect' => $j['url']];
        }

        // flutterwave
        $r = Http::withToken(SellerKeys::get($site, 'flutterwave_secret'))
            ->timeout(30)->post('https://api.flutterwave.com/v3/payments', [
                'tx_ref' => $order->reference(),
                'amount' => $order->total_minor / 100,
                'currency' => $order->currency,
                'redirect_url' => $callback,
                'customer' => ['email' => $order->customer_email ?: 'buyer@example.com', 'name' => $order->customer_name],
                'customizations' => ['title' => $site->name],
            ]);
        $j = $r->json();
        if (($j['status'] ?? '') !== 'success') {
            Log::warning('Flutterwave init failed', ['site' => $site->slug, 'body' => mb_substr($r->body(), 0, 300)]);

            return ['ok' => false, 'reason' => 'Payment could not start: '.($j['message'] ?? 'provider error')];
        }

        return ['ok' => true, 'provider' => 'flutterwave', 'redirect' => $j['data']['link'] ?? ($j['meta']['authorization']['link'] ?? null)];
    }

    /** Ask the provider whether a reference really got paid. */
    public function verify(Site $site, string $provider, string $reference): ?array
    {
        try {
            if ($provider === 'paystack') {
                $j = Http::withToken(SellerKeys::get($site, 'paystack_secret'))
                    ->timeout(30)->get('https://api.paystack.co/transaction/verify/'.rawurlencode($reference))->json();

                if (($j['status'] ?? false) && ($j['data']['status'] ?? '') === 'success') {
                    return ['paid' => true, 'amount_minor' => (int) $j['data']['amount'], 'ref' => $reference];
                }

                return ['paid' => false];
            }

            if ($provider === 'bachs') {
                // $reference = Bachs checkout id (kept in the order's payment_ref until paid).
                $j = $this->bachs($site)->get('/v1/checkout-sessions/'.rawurlencode($reference))->json() ?? [];
                $status = strtolower((string) ($j['status'] ?? ''));
                if (in_array($status, ['completed', 'complete', 'paid', 'succeeded'], true)) {
                    return ['paid' => true, 'ref' => (string) ($j['reference'] ?? '')];
                }

                return ['paid' => false];
            }

            if ($provider === 'paypal') {
                // $reference = PayPal order id. Capturing is how PayPal takes the money; it is safe to repeat.
                $http = $this->paypal($site);
                $r = $http->withBody('{}', 'application/json')->post('/v2/checkout/orders/'.rawurlencode($reference).'/capture');
                $j = $r->json() ?? [];
                if (($j['status'] ?? '') !== 'COMPLETED') {
                    $j = $this->paypal($site)->get('/v2/checkout/orders/'.rawurlencode($reference))->json() ?? [];
                }
                if (($j['status'] ?? '') === 'COMPLETED') {
                    $unit = $j['purchase_units'][0] ?? [];
                    $cap = $unit['payments']['captures'][0] ?? [];

                    return [
                        'paid' => true,
                        'amount_minor' => (int) round(((float) ($cap['amount']['value'] ?? 0)) * 100),
                        'ref' => (string) ($cap['custom_id'] ?? ($unit['custom_id'] ?? '')),
                    ];
                }

                return ['paid' => false];
            }

            if ($provider === 'moniepoint') {
                $token = $this->monnifyToken($site);
                $j = Http::withToken($token)->timeout(30)->get($this->monnifyBase($site).'/api/v2/merchant/transactions/query', ['paymentReference' => $reference])->json() ?? [];
                $body = $j['responseBody'] ?? [];
                if (($j['requestSuccessful'] ?? false) && strtoupper((string) ($body['paymentStatus'] ?? '')) === 'PAID') {
                    return ['paid' => true, 'amount_minor' => (int) round(((float) ($body['amountPaid'] ?? 0)) * 100), 'ref' => (string) ($body['paymentReference'] ?? $reference)];
                }

                return ['paid' => false];
            }

            if ($provider === 'stripe') {
                // $reference here is the Checkout Session id (cs_...); the order ref is checked by the caller.
                $j = Http::withToken(SellerKeys::get($site, 'stripe_secret'))
                    ->timeout(30)->get('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($reference))->json();

                if (($j['payment_status'] ?? '') === 'paid') {
                    return ['paid' => true, 'amount_minor' => (int) ($j['amount_total'] ?? 0), 'ref' => (string) ($j['client_reference_id'] ?? '')];
                }

                return ['paid' => false];
            }

            if ($provider === 'flutterwave') {
                $j = Http::withToken(SellerKeys::get($site, 'flutterwave_secret'))
                    ->timeout(30)->get('https://api.flutterwave.com/v3/transactions/verify_by_reference', ['tx_ref' => $reference])->json();

                if (($j['status'] ?? '') === 'success' && ($j['data']['status'] ?? '') === 'successful') {
                    return ['paid' => true, 'amount_minor' => (int) round(((float) $j['data']['amount']) * 100), 'ref' => $reference];
                }

                return ['paid' => false];
            }
        } catch (\Throwable $e) {
            Log::warning('Payment verify failed', ['provider' => $provider, 'ref' => $reference, 'error' => $e->getMessage()]);
        }

        return null;
    }

    /** Webhook authenticity: Paystack HMAC-SHA512 of the raw body; Flutterwave verif-hash header. */
    public function webhookValid(Site $site, string $provider, string $rawBody, ?string $signature, array $headers = []): bool
    {
        if ($provider === 'bachs') {
            return $this->stripeStyleValid(SellerKeys::get($site, 'bachs_webhook_secret'), $rawBody, $signature);
        }

        if ($provider === 'moniepoint') {
            // monnify-signature = HMAC-SHA512 (hex) of the raw body with the Monnify secret key.
            $secret = SellerKeys::get($site, 'monnify_secret');

            return $signature && $secret && hash_equals(hash_hmac('sha512', $rawBody, $secret), strtolower($signature));
        }

        if ($provider === 'paypal') {
            return $this->paypalWebhookValid($site, $rawBody, $headers);
        }

        if ($provider === 'paystack') {
            $secret = SellerKeys::get($site, 'paystack_secret');

            return $signature && $secret && hash_equals(hash_hmac('sha512', $rawBody, $secret), $signature);
        }

        if ($provider === 'flutterwave') {
            $secret = SellerKeys::get($site, 'flutterwave_secret');

            return $signature && $secret && hash_equals($secret, $signature);
        }

        if ($provider === 'stripe') {
            return $this->stripeStyleValid(SellerKeys::get($site, 'stripe_webhook_secret'), $rawBody, $signature);
        }

        return false;
    }

    /** "t=timestamp,v1=hmac_sha256(timestamp.body)" style header (Stripe and Bachs both use it). */
    private function stripeStyleValid(?string $secret, string $rawBody, ?string $header): bool
    {
        if (! $header || ! $secret) {
            return false;
        }
        $parts = [];
        foreach (explode(',', $header) as $kv) {
            [$k, $v] = array_pad(explode('=', trim($kv), 2), 2, '');
            $parts[trim($k)][] = trim($v);
        }
        $t = $parts['t'][0] ?? '';
        if ($t === '' || abs(time() - (int) $t) > 600) {
            return false;
        }
        $expected = hash_hmac('sha256', $t.'.'.$rawBody, $secret);
        foreach ($parts['v1'] ?? [] as $v1) {
            if (hash_equals($expected, $v1)) {
                return true;
            }
        }

        return false;
    }

    private function paypalWebhookValid(Site $site, string $rawBody, array $h): bool
    {
        $webhookId = SellerKeys::get($site, 'paypal_webhook_id');
        $event = json_decode($rawBody, true);
        if (! $webhookId || ! is_array($event) || empty($h['paypal-transmission-sig'])) {
            return false;
        }

        try {
            $j = $this->paypal($site)->post('/v1/notifications/verify-webhook-signature', [
                'auth_algo' => $h['paypal-auth-algo'] ?? '',
                'cert_url' => $h['paypal-cert-url'] ?? '',
                'transmission_id' => $h['paypal-transmission-id'] ?? '',
                'transmission_sig' => $h['paypal-transmission-sig'] ?? '',
                'transmission_time' => $h['paypal-transmission-time'] ?? '',
                'webhook_id' => $webhookId,
                'webhook_event' => $event,
            ])->json();

            return ($j['verification_status'] ?? '') === 'SUCCESS';
        } catch (\Throwable) {
            return false;
        }
    }

    // ---- Bachs.io (seller's own account) -----------------------------------------
    // POST /v1/products (one-off, fixed price) then POST /v1/checkout-sessions with a product_cart,
    // the same two calls the platform billing uses. Sandbox host when the seller ticks sandbox.

    private function bachs(Site $site): \Illuminate\Http\Client\PendingRequest
    {
        $base = SellerKeys::get($site, 'bachs_sandbox') ? 'https://sandbox-api.bachs.io' : 'https://api.bachs.io';

        return Http::withToken((string) SellerKeys::get($site, 'bachs_secret'))->baseUrl($base)->acceptJson()->timeout(30);
    }

    private function startBachs(Site $site, StoreOrder $order, string $callback): array
    {
        try {
            $product = $this->bachs($site)->withHeaders(['Idempotency-Key' => (string) \Illuminate\Support\Str::uuid()])->post('/v1/products', [
                'name' => mb_substr($site->name.' order '.$order->reference(), 0, 120),
                'price' => ['price_type' => 'fixed', 'currency' => strtoupper($order->currency), 'amount' => number_format($order->total_minor / 100, 2, '.', '')],
                'metadata' => ['pz_order' => $order->reference()],
            ]);
            $productId = $product->json('product_id') ?? $product->json('id');
            if ($product->failed() || ! $productId) {
                Log::warning('Bachs product failed', ['site' => $site->slug, 'body' => mb_substr($product->body(), 0, 300)]);

                return ['ok' => false, 'reason' => 'Payment could not start: '.($product->json('detail') ?: 'provider error')];
            }

            $r = $this->bachs($site)->withHeaders(['Idempotency-Key' => (string) \Illuminate\Support\Str::uuid()])->post('/v1/checkout-sessions', [
                'product_cart' => [['product_id' => $productId, 'quantity' => 1]],
                'customer' => ['email' => $order->customer_email ?: 'buyer@example.com', 'name' => $order->customer_name],
                'success_url' => $callback.'?bachs_ref='.rawurlencode($order->reference()),
                'cancel_url' => $callback.'?bachs_ref='.rawurlencode($order->reference()).'&cancelled=1',
                'reference' => $order->reference(),
                'billing_currency' => strtoupper($order->currency),
                'metadata' => ['pz_order' => $order->reference()],
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'reason' => 'We could not reach the payment provider. Try again in a minute.'];
        }

        $url = $r->json('checkout_url') ?? $r->json('url');
        if ($r->failed() || ! $url) {
            Log::warning('Bachs checkout failed', ['site' => $site->slug, 'body' => mb_substr($r->body(), 0, 300)]);

            return ['ok' => false, 'reason' => 'Payment could not start: '.($r->json('detail') ?: 'provider error')];
        }

        // Keep the checkout id so the return page can ask Bachs whether it was paid.
        $order->forceFill(['payment_ref' => $r->json('checkout_id') ?? $r->json('id')])->save();

        return ['ok' => true, 'provider' => 'bachs', 'redirect' => $url];
    }

    // ---- PayPal (Orders v2) --------------------------------------------------------

    private function paypal(Site $site): \Illuminate\Http\Client\PendingRequest
    {
        $base = SellerKeys::get($site, 'paypal_sandbox') ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
        $token = Http::asForm()->withBasicAuth((string) SellerKeys::get($site, 'paypal_client_id'), (string) SellerKeys::get($site, 'paypal_secret'))
            ->timeout(30)->post($base.'/v1/oauth2/token', ['grant_type' => 'client_credentials'])->json('access_token');

        return Http::withToken((string) $token)->baseUrl($base)->acceptJson()->timeout(30);
    }

    private function startPaypal(Site $site, StoreOrder $order, string $callback): array
    {
        try {
            $r = $this->paypal($site)->withHeaders(['PayPal-Request-Id' => $order->reference()])->post('/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'custom_id' => $order->reference(),
                    'description' => mb_substr($site->name.' order '.$order->reference(), 0, 120),
                    'amount' => ['currency_code' => strtoupper($order->currency), 'value' => number_format($order->total_minor / 100, 2, '.', '')],
                ]],
                'payment_source' => ['paypal' => ['experience_context' => [
                    'brand_name' => mb_substr($site->name, 0, 120),
                    'user_action' => 'PAY_NOW',
                    'return_url' => $callback.'?pp_ref='.rawurlencode($order->reference()),
                    'cancel_url' => $callback.'?pp_ref='.rawurlencode($order->reference()).'&cancelled=1',
                ]]],
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'reason' => 'We could not reach PayPal. Try again in a minute.'];
        }

        $j = $r->json() ?? [];
        $link = collect($j['links'] ?? [])->first(fn ($l) => in_array($l['rel'] ?? '', ['payer-action', 'approve'], true))['href'] ?? null;
        if ($r->failed() || ! $link) {
            Log::warning('PayPal order failed', ['site' => $site->slug, 'body' => mb_substr($r->body(), 0, 300)]);

            return ['ok' => false, 'reason' => 'Payment could not start: '.($j['message'] ?? 'provider error')];
        }

        return ['ok' => true, 'provider' => 'paypal', 'redirect' => $link];
    }

    // ---- Moniepoint (collections run on Monnify) ---------------------------------

    private function monnifyBase(Site $site): string
    {
        return SellerKeys::get($site, 'monnify_sandbox') ? 'https://sandbox.monnify.com' : 'https://api.monnify.com';
    }

    private function monnifyToken(Site $site): string
    {
        $r = Http::withBasicAuth((string) SellerKeys::get($site, 'monnify_api_key'), (string) SellerKeys::get($site, 'monnify_secret'))
            ->timeout(30)->post($this->monnifyBase($site).'/api/v1/auth/login');

        return (string) $r->json('responseBody.accessToken');
    }

    private function startMoniepoint(Site $site, StoreOrder $order, string $callback): array
    {
        try {
            $token = $this->monnifyToken($site);
            if ($token === '') {
                return ['ok' => false, 'reason' => 'Payment could not start: the Moniepoint keys were refused. Ask the shop to check them.'];
            }
            $r = Http::withToken($token)->timeout(30)->post($this->monnifyBase($site).'/api/v1/merchant/transactions/init-transaction', [
                'amount' => round($order->total_minor / 100, 2),
                'customerName' => $order->customer_name ?: 'Customer',
                'customerEmail' => $order->customer_email ?: 'buyer@example.com',
                'paymentReference' => $order->reference(),
                'paymentDescription' => mb_substr($site->name.' order', 0, 100),
                'currencyCode' => strtoupper($order->currency),
                'contractCode' => (string) SellerKeys::get($site, 'monnify_contract'),
                'redirectUrl' => $callback.'?mn_ref='.rawurlencode($order->reference()),
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'reason' => 'We could not reach the payment provider. Try again in a minute.'];
        }

        $url = $r->json('responseBody.checkoutUrl');
        if (! $r->json('requestSuccessful') || ! $url) {
            Log::warning('Moniepoint init failed', ['site' => $site->slug, 'body' => mb_substr($r->body(), 0, 300)]);

            return ['ok' => false, 'reason' => 'Payment could not start: '.($r->json('responseMessage') ?: 'provider error')];
        }

        return ['ok' => true, 'provider' => 'moniepoint', 'redirect' => $url];
    }

    private function callbackUrl(Site $site): string
    {
        return config('pagezo.scheme').'://'.($site->activeDomain()?->host ?? $site->slug.'.'.config('pagezo.primary_domain')).'/_pz/pay/callback';
    }
}
