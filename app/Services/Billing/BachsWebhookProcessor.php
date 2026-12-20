<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Support\Money;

class BachsWebhookProcessor
{
    public function __construct(private readonly SubscriptionSync $sync, private readonly BillingService $billing)
    {
    }

    /** @return string 'processed' or 'ignored' */
    public function process(WebhookEvent $event): string
    {
        $type = $event->type;
        $data = $event->payload['data'] ?? [];
        $at = $event->event_created_at ?? now();

        switch ($type) {
            case 'checkout.completed':
                return $this->checkoutCompleted($data) ? 'processed' : 'ignored';

            // A paid upgrade can arrive as this event first. Other payments are handled by invoice.paid.
            case 'collection.succeeded':
                return $this->collectionSucceeded($data) ? 'processed' : 'ignored';

            case 'customer.subscription.created':
            case 'customer.subscription.updated':
                return $this->sync->apply($data, $at, $type) ? 'processed' : 'ignored';

            case 'customer.subscription.deleted':
                return $this->sync->apply($data, $at, $type, 'canceled') ? 'processed' : 'ignored';

            case 'invoice.created':
            case 'invoice.paid':
            case 'invoice.payment_failed':
                return $this->sync->invoice($data, $type, $at) ? 'processed' : 'ignored';

            case 'refund.paid':
                return $this->refundPaid($data) ? 'processed' : 'ignored';

            default:
                return 'ignored';
        }
    }

    /** collection.succeeded: only act on our upgrade payments. Everything else is ignored. */
    private function collectionSucceeded(array $data): bool
    {
        if (empty($data['metadata']['pz_upgrade_sub'])) {
            return false;
        }

        if (strtoupper((string) ($data['status'] ?? 'SUCCEEDED')) !== 'SUCCEEDED') {
            return false;
        }

        return $this->upgradePaid($data);
    }

    /**
     * A paid checkout is one of two things:
     *  1. an upgrade payment (we put pz_upgrade_* in its metadata), or
     *  2. a new subscription checkout.
     */
    private function checkoutCompleted(array $data): bool
    {
        if (! empty($data['metadata']['pz_upgrade_sub'])) {
            return $this->upgradePaid($data);
        }

        return $this->subscriptionCheckoutCompleted($data);
    }

    /** The difference for a plan upgrade is paid: now move the Bachs subscription to the new plan. */
    private function upgradePaid(array $data): bool
    {
        $sub = Subscription::find($data['metadata']['pz_upgrade_sub']);
        $plan = Plan::find($data['metadata']['pz_upgrade_plan'] ?? '');

        if (! $sub || ! $plan) {
            throw new \RuntimeException('Upgrade checkout '.($data['checkout_id'] ?? '?').' has no matching subscription or plan.');
        }

        // Throws if Bachs refuses. The job is then retried, and the payment is not lost.
        $this->billing->applyPaidUpgrade($sub, $plan);

        return true;
    }

    /** Links our pending subscription to the Bachs checkout, subscription and customer. */
    private function subscriptionCheckoutCompleted(array $data): bool
    {
        if (($data['mode'] ?? null) !== 'subscription') {
            logger()->warning('Bachs checkout completed as a one-time payment, not a subscription', [
                'checkout_id' => $data['checkout_id'] ?? null,
                'reference' => $data['reference'] ?? null,
            ]);

            return false;
        }

        $sub = $this->sync->locate(['subscription_id' => $data['subscription']['subscription_id'] ?? null, 'metadata' => $data['metadata'] ?? []], $data['reference'] ?? null);

        if (! $sub) {
            throw new \RuntimeException('Checkout '.($data['checkout_id'] ?? '?').' has no matching local subscription.');
        }

        $sub->forceFill(array_filter([
            'bachs_checkout_id' => $data['checkout_id'] ?? null,
            'bachs_subscription_id' => $sub->bachs_subscription_id ?: ($data['subscription']['subscription_id'] ?? null),
            'bachs_customer_id' => $data['customer']['customer_id'] ?? null,
        ]))->save();

        if (! empty($data['customer']['customer_id'])) {
            User::whereKey($sub->user_id)->update(['bachs_customer_id' => $data['customer']['customer_id']]);
        }

        return true;
    }

    private function refundPaid(array $data): bool
    {
        $invoice = Invoice::where('bachs_charge_id', $data['charge_id'] ?? '')->first();
        if (! $invoice) {
            return false;
        }

        $invoice->refunded_cents = min($invoice->amount_paid_cents, $invoice->refunded_cents + Money::cents($data['refunded_amount'] ?? 0));
        $invoice->save();

        return true;
    }
}