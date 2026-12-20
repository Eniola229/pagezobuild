<?php

namespace App\Services\Billing;

use App\Models\BachsProduct;
use App\Models\Plan;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Creates the products Pagezo sells in its own Bachs account, straight from the plans in the admin panel.
 * Nothing has to be created by hand in the Bachs dashboard.
 *
 * One Bachs product exists per plan + billing period + price + trial length (+ discount variant).
 * It is created the first time it is needed, remembered in the bachs_products table, and reused after.
 * Change a plan's price and a new product is created for new buyers; existing subscribers keep theirs.
 * Subscriptions bill in USD only today, so every product is priced in USD.
 */
class BachsCatalog
{
    public function __construct(private readonly BachsClient $bachs)
    {
    }

    public function configured(): bool
    {
        return $this->bachs->configured();
    }

    /** Can this plan be bought for this period? True whenever Bachs is set up and the plan has a price. */
    public function sellable(Plan $plan, string $interval): bool
    {
        return $this->bachs->configured()
            && in_array($interval, ['month', 'year'], true)
            && ! $plan->is_free
            && $plan->priceCents($interval) > 0;
    }

    /** The Bachs product id if it already exists. Never calls Bachs. */
    public function find(Plan $plan, string $interval, bool $trial = false, ?int $amountCents = null, ?string $variant = null): ?string
    {
        if (! $this->sellable($plan, $interval)) {
            return null;
        }

        $trialDays = $trial ? (int) $plan->trial_days : 0;
        $amount = $amountCents ?? $plan->priceCents($interval);

        return $this->lookup($this->key($plan, $interval, $amount, $trialDays, $variant));
    }

    /** The Bachs product id, creating the product in Bachs the first time. */
    public function productId(Plan $plan, string $interval, bool $trial = false, ?int $amountCents = null, ?string $variant = null): string
    {
        if (! $this->sellable($plan, $interval)) {
            throw new BillingException('This plan cannot be bought right now.');
        }

        $amount = $amountCents ?? $plan->priceCents($interval);
        if ($amount <= 0) {
            throw new BillingException('This price cannot be charged online.');
        }

        $trialDays = $trial ? max(0, (int) $plan->trial_days) : 0;
        $key = $this->key($plan, $interval, $amount, $trialDays, $variant);

        if ($id = $this->lookup($key)) {
            return $id;
        }

        $lock = Cache::lock('bachs-product:'.$key, 30);

        try {
            $lock->block(15);
        } catch (LockTimeoutException) {
            throw new BillingException('Setting up this plan is taking longer than usual. Please try again in a moment.');
        }

        try {
            // Someone else may have created it while we waited for the lock.
            if ($id = $this->lookup($key)) {
                return $id;
            }

            try {
                $product = $this->bachs->createProduct($this->payload($plan, $interval, $amount, $trialDays, $variant, $key));
            } catch (BachsException $e) {
                throw new BillingException($e->getMessage());
            }

            $id = (string) ($product['id'] ?? $product['product_id'] ?? '');
            if ($id === '') {
                throw new BillingException('The payment provider did not return a product. Please try again.');
            }

            BachsProduct::create([
                'mode' => $this->bachs->mode(),
                'product_key' => $key,
                'plan_id' => (string) $plan->id,
                'interval' => $interval,
                'kind' => $variant ? 'coupon' : ($trialDays > 0 ? 'trial' : 'plan'),
                'amount_cents' => $amount,
                'trial_days' => $trialDays,
                'bachs_product_id' => $id,
            ]);

            return $id;
        } finally {
            $lock->release();
        }
    }

    /**
     * Creates every product the paid plans need (monthly and yearly, with and without trial).
     * Used by `php artisan bachs:sync-products`. Safe to run any number of times.
     *
     * @return array<int,array{plan:string,interval:string,kind:string,product:?string,error:?string}>
     */
    public function syncAll(): array
    {
        $report = [];

        foreach (Plan::query()->where('is_free', false)->get() as $plan) {
            foreach (['month', 'year'] as $interval) {
                if (! $this->sellable($plan, $interval)) {
                    continue;
                }

                $variants = [['plan', false]];
                if ((int) $plan->trial_days > 0) {
                    $variants[] = ['trial', true];
                }

                foreach ($variants as [$kind, $trial]) {
                    $row = ['plan' => (string) $plan->name, 'interval' => $interval, 'kind' => $kind, 'product' => null, 'error' => null];

                    try {
                        $row['product'] = $this->productId($plan, $interval, $trial);
                    } catch (BillingException $e) {
                        $row['error'] = $e->getMessage();
                    }

                    $report[] = $row;
                }
            }
        }

        return $report;
    }

    private function lookup(string $key): ?string
    {
        return BachsProduct::query()
            ->where('mode', $this->bachs->mode())
            ->where('product_key', $key)
            ->value('bachs_product_id');
    }

    private const CATALOG_VERSION = 'v2'; // bump this whenever the product payload changes

    private function key(Plan $plan, string $interval, int $amountCents, int $trialDays, ?string $variant): string
    {
        return sha1(implode('|', [self::CATALOG_VERSION, 'plan', $plan->id, $interval, $amountCents, $trialDays, $variant ?? '-']));
    }
    private function payload(Plan $plan, string $interval, int $amountCents, int $trialDays, ?string $variant, string $key): array
    {
        $name = trim($plan->name).' ('.($interval === 'year' ? 'Yearly' : 'Monthly').')'.($variant ? ' - discounted' : '');

        $payload = [
            'name' => mb_substr($name, 0, 120),
            'price' => [
                'price_type' => 'fixed',
                'currency' => 'USD',
                'amount' => number_format($amountCents / 100, 2, '.', ''),
            ],
            'billing_cycle' => ['interval' => $interval, 'frequency' => 1],
            'metadata' => array_filter([
                'pz_plan' => (string) ($plan->slug ?? $plan->id),
                'pz_interval' => $interval,
                'pz_variant' => $variant,
                'pz_key' => substr($key, 0, 16),
            ]),
        ];

        if (filled($plan->description)) {
            $payload['description'] = mb_substr(strip_tags((string) $plan->description), 0, 300);
        }

        if ($trialDays > 0) {
            $payload['trial_period'] = ['interval' => 'day', 'frequency' => $trialDays];
        }

        return $payload;
    }
}
