<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Entitlements;
use App\Services\Tracking\TrackingManager;
use App\Support\Hosts;
use Illuminate\Support\Str;

class BillingService
{
    public function __construct(
        private readonly BachsClient $bachs,
        private readonly BachsCatalog $catalog,
        private readonly CouponService $coupons,
        private readonly TrackingManager $tracking,
    ) {
    }

    public function hasLiveSubscription(User $user): bool
    {
        return $user->subscriptions()->where('source', 'bachs')->whereIn('status', ['trialing', 'active', 'past_due', 'unpaid', 'paused'])->exists();
    }

    /** Will this customer get the free trial on this plan? Once per account, card required. */
    public function trialApplies(User $user, Plan $plan, string $interval): bool
    {
        return $plan->trial_days > 0 && ! $user->trial_used_at && $this->catalog->sellable($plan, $interval);
    }

    /** Creates the Bachs checkout and returns the URL to send the customer to. */
    public function startCheckout(User $user, Plan $plan, string $interval, ?string $couponCode): string
    {
        if (! in_array($interval, ['month', 'year'], true) || ! $this->catalog->sellable($plan, $interval)) {
            throw new BillingException('This plan cannot be bought right now.');
        }
        if ($this->hasLiveSubscription($user)) {
            throw new BillingException('You already have a subscription. Change your plan from the billing page.');
        }

        $trial = $this->trialApplies($user, $plan, $interval);
        $coupon = null;
        $amount = $plan->priceCents($interval);

        if ($couponCode) {
            try {
                $coupon = $this->coupons->check($couponCode, $plan, $interval, $user, $trial);
            } catch (CouponException $e) {
                throw new BillingException($e->getMessage());
            }
            $amount = $coupon->discountedCents($amount);

            if ($amount <= 0) {
                throw new BillingException('This discount code cannot be used for online checkout.');
            }
        }

        // The product is created in Bachs the first time it is needed (see BachsCatalog).
        $productId = $coupon
            ? $this->catalog->productId($plan, $interval, $trial, $amount, 'coupon-'.$coupon->id)
            : $this->catalog->productId($plan, $interval, $trial);

        Subscription::where('user_id', $user->id)->where('status', 'pending')->delete();

        $sub = Subscription::create([
            'user_id' => $user->id, 'plan_id' => $plan->id, 'interval' => $interval, 'status' => 'pending', 'source' => 'bachs',
            'bachs_product_id' => $productId, 'coupon_id' => $coupon?->id, 'amount_cents' => $amount, 'currency' => 'USD',
        ]);

        try {
            $checkout = $this->bachs->createCheckout([
                'product_cart' => [['product_id' => $productId]],
                'customer' => $user->bachs_customer_id
                    ? ['customer_id' => $user->bachs_customer_id]
                    : ['email' => $user->email, 'name' => $user->name],
                'success_url' => Hosts::primaryUrl('app/billing/return'),
                'cancel_url' => Hosts::primaryUrl('app/billing'),
                'reference' => $sub->id,
                'billing_currency' => 'USD',
                'expires_in_minutes' => 60,
                'metadata' => array_filter([
                    'pz_sub' => $sub->id, 'pz_user' => $user->id, 'pz_plan' => $plan->slug,
                    'pz_interval' => $interval, 'pz_coupon' => $coupon?->code,
                ]),
            ]);
        } catch (BachsException $e) {
            $sub->delete();
            throw new BillingException($e->getMessage());
        }

        $sub->forceFill(['bachs_checkout_id' => $checkout['checkout_id'] ?? null])->save();

        $this->tracking->track('checkout_started', $user, ['value_cents' => $amount, 'currency' => 'USD', 'browser' => true]);

        return (string) $checkout['checkout_url'];
    }

    /** Cancel at the end of the paid period. Our records update when Bachs confirms by webhook. */
    public function cancel(Subscription $sub, ?string $reason): void
    {
        if ($sub->source === 'admin') {
            $sub->forceFill(['status' => 'canceled', 'ended_at' => now(), 'cancel_reason' => $reason])->save();
            Entitlements::flush();

            return;
        }

        try {
            $this->bachs->cancelSubscription((string) $sub->bachs_subscription_id, true, $reason);
        } catch (BachsException $e) {
            throw new BillingException($e->getMessage());
        }

        $sub->forceFill(['cancel_at_period_end' => true, 'cancel_reason' => $reason])->save();
    }

    /**
     * Returns a Bachs checkout URL when the customer must pay first (upgrade),
     * or null when the change was applied straight away.
     */
    public function changePlan(Subscription $sub, Plan $plan): ?string
    {
        if ($sub->source !== 'bachs' || ! $sub->bachs_subscription_id || ! in_array($sub->status, ['trialing', 'active'], true) || ! $this->catalog->sellable($plan, $sub->interval)) {
            throw new BillingException('You cannot change to this plan right now.');
        }

        $newCents = $plan->priceCents($sub->interval);
        $oldCents = (int) $sub->amount_cents;

        // Paying customer moving up: collect the remaining difference on a Bachs checkout first.
        if ($sub->status === 'active' && $newCents > $oldCents && $sub->current_period_start && $sub->current_period_end) {
            $due = $this->proratedDifference($sub, $newCents - $oldCents);

            if ($due > 0) {
                return $this->startUpgradeCheckout($sub, $plan, $due);
            }
        }

        // Trial, downgrade, or nothing to pay: switch now (a downgrade is credited by Bachs).
        $this->switchProduct($sub, $plan, 'invoice_now');

        return null;
    }

    /** Called by the webhook once the upgrade payment is confirmed. Safe to run twice. */
    public function applyPaidUpgrade(Subscription $sub, Plan $plan): void
    {
        $productId = $this->catalog->productId($plan, $sub->interval);

        if ($sub->plan_id === $plan->id && $sub->bachs_product_id === $productId) {
            return; // already done
        }

        // Already paid, so no proration here. Bachs bills the new price from the next renewal.
        $this->switchProduct($sub, $plan, 'none');
    }

    private function switchProduct(Subscription $sub, Plan $plan, string $proration): void
    {
        $productId = $this->catalog->productId($plan, $sub->interval);

        try {
            $this->bachs->updateSubscription((string) $sub->bachs_subscription_id, ['product_id' => $productId, 'proration_behavior' => $proration]);
        } catch (BachsException $e) {
            throw new BillingException($e->getMessage());
        }

        $sub->forceFill([
            'plan_id' => $plan->id, 'bachs_product_id' => $productId,
            'amount_cents' => $plan->priceCents($sub->interval),
            'coupon_id' => null, 'coupon_cycles_remaining' => null,
        ])->save();

        Entitlements::flush();
    }

    /** The price difference for the part of the period that is left. */
    private function proratedDifference(Subscription $sub, int $diffCents): int
    {
        $total = $sub->current_period_start->diffInSeconds($sub->current_period_end, true);
        if ($total <= 0) {
            return $diffCents;
        }

        $left = max(0, now()->diffInSeconds($sub->current_period_end, false));

        return (int) round($diffCents * min(1, $left / $total));
    }

    private function startUpgradeCheckout(Subscription $sub, Plan $plan, int $dueCents): string
    {
        $user = User::findOrFail($sub->user_id);

        if (! $user->bachs_customer_id) {
            throw new BillingException('There is no billing profile for your account yet.');
        }

        try {
            $checkout = $this->bachs->createCheckout([
                'pricing' => ['currency' => 'USD', 'amount' => number_format($dueCents / 100, 2, '.', '')],
                'customer' => ['customer_id' => $user->bachs_customer_id],
                'success_url' => Hosts::primaryUrl('app/billing/return'),
                'cancel_url' => Hosts::primaryUrl('app/billing'),
                'reference' => 'upg-'.Str::uuid(),
                'billing_currency' => 'USD',
                'expires_in_minutes' => 60,
                'metadata' => [
                    'pz_upgrade_sub' => (string) $sub->id,
                    'pz_upgrade_plan' => (string) $plan->id,
                    'pz_user' => (string) $user->id,
                ],
            ]);
        } catch (BachsException $e) {
            throw new BillingException($e->getMessage());
        }

        return (string) $checkout['checkout_url'];
    }
    public function portalUrl(User $user): string
    {
        if (! $user->bachs_customer_id) {
            throw new BillingException('There is no billing profile for your account yet.');
        }

        try {
            return $this->bachs->portalUrl($user->bachs_customer_id);
        } catch (BachsException $e) {
            throw new BillingException($e->getMessage());
        }
    }

    /** Admin gives a plan without payment (a complimentary plan). */
    public function grantComplimentary(User $user, Plan $plan, ?\DateTimeInterface $until): Subscription
    {
        $user->subscriptions()->where('source', 'admin')->whereIn('status', ['active'])->update(['status' => 'canceled', 'ended_at' => now()]);

        $sub = Subscription::create([
            'user_id' => $user->id, 'plan_id' => $plan->id, 'interval' => 'month', 'status' => 'active', 'source' => 'admin',
            'amount_cents' => 0, 'admin_ends_at' => $until,
        ]);

        Entitlements::flush();
        SiteAvailability::refresh($user);

        return $sub;
    }

    /** Move the end of a trial. A future date adds or extends it; nothing is charged until it ends. */
    public function extendTrial(Subscription $sub, \DateTimeInterface $newEnd): void
    {
        if ($sub->source !== 'bachs' || ! $sub->bachs_subscription_id) {
            throw new BillingException('Only subscriptions paid through Bachs have a trial to extend.');
        }

        try {
            $this->bachs->updateSubscription($sub->bachs_subscription_id, ['trial_end' => \Illuminate\Support\Carbon::instance($newEnd)->utc()->format('Y-m-d\TH:i:s\Z')]);
        } catch (BachsException $e) {
            throw new BillingException($e->getMessage());
        }
    }

    /** After the coupon's cycles are used up, move back to the normal price. Safe to call again. */
    public function revertCoupon(Subscription $sub): bool
    {
        $plan = $sub->plan;

        if (! $plan || ! $sub->bachs_subscription_id || ! $this->catalog->sellable($plan, $sub->interval)) {
            return true;
        }

        try {
            $normal = $this->catalog->productId($plan, $sub->interval);

            if ($sub->bachs_product_id === $normal) {
                return true;
            }

            // "next_cycle": no charge now, the normal price starts with the next renewal.
            $this->bachs->updateSubscription($sub->bachs_subscription_id, ['product_id' => $normal, 'proration_behavior' => 'next_cycle']);
        } catch (BillingException|BachsException $e) {
            logger()->warning('Could not end coupon price', ['subscription' => $sub->id, 'error' => $e->getMessage()]);

            return false;
        }

        $sub->forceFill(['bachs_product_id' => $normal, 'amount_cents' => $plan->priceCents($sub->interval), 'coupon_cycles_remaining' => null])->save();

        return true;
    }
}
