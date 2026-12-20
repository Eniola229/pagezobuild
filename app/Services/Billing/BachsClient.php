<?php

namespace App\Services\Billing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Platform billing on Pagezo's own Bachs account. Endpoints are from docs.bachs.io (Dec 2026). */
class BachsClient
{
    public function configured(): bool
    {
        return (bool) config('billing.bachs.secret_key');
    }

    /** "live" for sk_live_ keys, otherwise "sandbox". */
    public function mode(): string
    {
        return str_starts_with((string) config('billing.bachs.secret_key'), 'sk_live_') ? 'live' : 'sandbox';
    }

    private function baseUrl(): string
    {
        $configured = (string) config('billing.bachs.base_url');

        if ($configured !== '') {
            return $configured;
        }

        return $this->mode() === 'live' ? 'https://api.bachs.io' : 'https://sandbox-api.bachs.io';
    }

    private function http(): PendingRequest
    {
        return Http::withToken((string) config('billing.bachs.secret_key'))
            ->baseUrl($this->baseUrl())
            ->acceptJson()->asJson()->timeout(20);
    }

    /**
     * POST /v1/products. Creates a product with its price. A billing_cycle makes it recurring,
     * a trial_period adds a free trial. Money is a decimal string ("29.00"), never cents.
     */
    public function createProduct(array $payload): array
    {
        return $this->send('post', '/v1/products', $payload, true);
    }

    /** GET /v1/products/{id}. */
    public function getProduct(string $id): array
    {
        return $this->send('get', '/v1/products/'.$id);
    }

    /** GET /v1/currencies/supported. Currencies Bachs can collect in. */
    public function supportedCurrencies(): array
    {
        return $this->send('get', '/v1/currencies/supported');
    }

    /** POST /v1/checkout-sessions. Subscriptions are created only by completing a checkout. */
    public function createCheckout(array $payload): array
    {
        return $this->send('post', '/v1/checkout-sessions', $payload, true);
    }

    public function getSubscription(string $id): array
    {
        return $this->send('get', '/v1/subscriptions/'.$id);
    }

    /**
     * PATCH /v1/subscriptions/{id}. One change per request: product_id, trial_end, seats, metadata.
     * proration_behavior (with product_id) is "invoice_now" or "next_cycle".
     */
    public function updateSubscription(string $id, array $change): array
    {
        return $this->send('patch', '/v1/subscriptions/'.$id, $change, true);
    }

    /** DELETE /v1/subscriptions/{id}. cancel_at_period_end true keeps access until the period ends. */
    public function cancelSubscription(string $id, bool $atPeriodEnd, ?string $reason = null): array
    {
        return $this->send('delete', '/v1/subscriptions/'.$id, array_filter([
            'cancel_at_period_end' => $atPeriodEnd,
            'reason' => $reason ? Str::limit($reason, 250, '') : null,
        ], fn ($v) => $v !== null));
    }

    /** POST /v1/customers/{id}/portal-sessions. Returns the short-lived URL. */
    public function portalUrl(string $customerId): string
    {
        return (string) ($this->send('post', '/v1/customers/'.$customerId.'/portal-sessions', [], true)['url'] ?? '');
    }

    /** POST /v1/refunds. Amount is a decimal string in the payment's settlement currency; omit for a full refund. */
    public function refund(string $chargeId, string $reference, ?string $amount = null, ?string $reason = null): array
    {
        return $this->send('post', '/v1/refunds', array_filter([
            'charge_id' => $chargeId, 'reference' => $reference, 'amount' => $amount, 'reason' => $reason,
        ], fn ($v) => $v !== null), true);
    }

    private function send(string $method, string $path, array $data = [], bool $idempotent = false): array
    {
        if (! $this->configured()) {
            throw new BachsException('Payments are not set up yet. Add BACHS_SECRET_KEY to .env.', 'NOT_CONFIGURED');
        }

        try {
            $request = $this->http();
            if ($idempotent) {
                $request = $request->withHeaders(['Idempotency-Key' => (string) Str::uuid()]);
            }
            $response = match ($method) {
                'get' => $request->get($path, $data),
                'post' => $request->post($path, $data),
                'patch' => $request->patch($path, $data),
                'delete' => $request->send('DELETE', $path, ['json' => $data]),
            };
        } catch (ConnectionException $e) {
            throw new BachsException('We could not reach the payment provider. Please try again in a minute.', 'CONNECTION', 0);
        }

        if ($response->failed()) {
            $code = $response->json('error_code');
            logger()->warning('Bachs error', ['path' => $path, 'status' => $response->status(), 'code' => $code, 'detail' => $response->json('detail')]);

            throw new BachsException(
                $response->status() >= 500
                    ? 'The payment provider had a problem. Please try again in a minute.'
                    : (string) ($response->json('detail') ?: 'The payment provider refused the request.'),
                $code,
                $response->status()
            );
        }

        return $response->json() ?? [];
    }
}
