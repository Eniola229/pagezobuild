<?php

namespace App\Services\Billing;

use App\Models\CouponRedemption;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\User;
use App\Services\Entitlements;
use App\Services\Tracking\TrackingManager;
use App\Support\Hosts;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns Bachs data (webhooks, or a fetched subscription) into our own records.
 * Safe to run twice with the same data, and ignores events older than what we already hold.
 */
class SubscriptionSync
{
    public function __construct(private readonly TrackingManager $tracking)
    {
    }

    public function locate(array $data, ?string $reference = null): ?Subscription
    {
        $id = $data['subscription_id'] ?? $data['id'] ?? null;
        $sub = $id ? Subscription::where('bachs_subscription_id', $id)->first() : null;

        $ref = $data['metadata']['pz_sub'] ?? $reference;
        if (! $sub && $ref && Str::isUuid($ref)) {
            $sub = Subscription::find($ref);
        }

        return $sub;
    }

    private function ts(mixed $v): ?Carbon
    {
        return $v ? Carbon::parse($v) : null;
    }

    /** Returns true when something changed. */
    public function apply(array $data, Carbon $eventAt, string $eventType, ?string $forceStatus = null): bool
    {
        $sub = $this->locate($data);
        if (! $sub) {
            throw new \RuntimeException('No local subscription for Bachs subscription '.($data['subscription_id'] ?? '?').'.');
        }

        if ($sub->last_event_at && $eventAt->lt($sub->last_event_at)) {
            return false; // an older event arriving late
        }

        return DB::transaction(function () use ($sub, $data, $eventAt, $eventType, $forceStatus) {
            $sub = Subscription::whereKey($sub->id)->lockForUpdate()->first();
            $user = User::find($sub->user_id);
            $from = $sub->status;
            $first = $sub->bachs_subscription_id === null;

            $status = $forceStatus ?? ($data['status'] ?? $sub->status);
            $cancelAtEnd = (bool) ($data['cancel_at_period_end'] ?? false);

            if ($status === 'canceled') {
                $reason = (string) ($data['cancellation_reason'] ?? $data['cancel_reason'] ?? '');
                $failed = $reason === 'payment_failed' || $from === 'past_due' || $sub->past_due_since !== null;
                $status = $failed && ! $cancelAtEnd ? 'expired' : 'canceled';
            }

            $productId = $data['product_id'] ?? $sub->bachs_product_id;
            $plan = $productId && $productId !== $sub->bachs_product_id
                ? ($this->planForProduct($productId) ?? $sub->plan)
                : $sub->plan;

            $sub->fill([
                'bachs_subscription_id' => $data['subscription_id'] ?? $data['id'] ?? $sub->bachs_subscription_id,
                'bachs_customer_id' => $data['customer']['customer_id'] ?? $sub->bachs_customer_id,
                'bachs_product_id' => $productId,
                'plan_id' => $plan?->id ?? $sub->plan_id,
                'status' => $status,
                'amount_cents' => isset($data['amount']) ? Money::cents($data['amount']) : $sub->amount_cents,
                'currency' => $data['currency'] ?? $sub->currency,
                'trial_ends_at' => $this->ts($data['trial_end'] ?? null),
                'current_period_start' => $this->ts($data['current_period_start'] ?? null) ?? $sub->current_period_start,
                'current_period_end' => $this->ts($data['current_period_end'] ?? null) ?? $sub->current_period_end,
                'next_billed_at' => $this->ts($data['next_billed_at'] ?? null),
                'cancel_at_period_end' => $cancelAtEnd,
                'canceled_at' => $this->ts($data['canceled_at'] ?? null) ?? $sub->canceled_at,
                'last_event_at' => $eventAt,
            ]);

            if ($status === 'past_due' && ! $sub->past_due_since) {
                $sub->past_due_since = $eventAt;
            }
            if (in_array($status, ['active', 'trialing'], true)) {
                $sub->past_due_since = null;
            }
            if (in_array($status, ['canceled', 'expired'], true)) {
                $sub->ended_at = $sub->canceled_at ?? $eventAt;
            }

            $sub->save();

            if ($user) {
                $updates = [];
                if (! empty($data['customer']['customer_id']) && $user->bachs_customer_id !== $data['customer']['customer_id']) {
                    $updates['bachs_customer_id'] = $data['customer']['customer_id'];
                }
                if (($status === 'trialing' || ! empty($data['trial_end'])) && ! $user->trial_used_at) {
                    $updates['trial_used_at'] = now();
                }
                if ($updates) {
                    $user->forceFill($updates)->save();
                }
            }

            if ($first || $eventType === 'customer.subscription.created') {
                $this->recordCoupon($sub);
            }

            if ($from !== $status || $eventType === 'customer.subscription.created') {
                SubscriptionEvent::create([
                    'subscription_id' => $sub->id, 'type' => $eventType, 'from_status' => $from, 'to_status' => $status,
                    'data' => ['product_id' => $productId, 'cancel_at_period_end' => $cancelAtEnd], 'created_at' => now(),
                ]);
            }

            if ($user) {
                if ($status === 'trialing' && $from !== 'trialing') {
                    $this->tracking->track('trial_started', $user, ['value_cents' => 0]);
                }
                if (in_array($status, ['canceled', 'expired'], true) && ! in_array($from, ['canceled', 'expired'], true)) {
                    BillingMail::send($user, $status === 'expired' ? 'expired' : 'cancelled', ['plan' => $sub->plan?->name]);
                }
                Entitlements::flush();
                SiteAvailability::refresh($user);
            }

            return true;
        });
    }

    private function planForProduct(string $productId): ?Plan
    {
        $planId = \App\Models\BachsProduct::where('bachs_product_id', $productId)->value('plan_id');

        return ($planId ? Plan::find($planId) : null)
            ?? Plan::find(\App\Models\CouponPrice::where('bachs_product_id', $productId)->orWhere('bachs_trial_product_id', $productId)->value('plan_id'));
    }

    private function recordCoupon(Subscription $sub): void
    {
        if (! $sub->coupon_id || CouponRedemption::where('subscription_id', $sub->id)->exists()) {
            return;
        }

        $coupon = $sub->coupon;
        CouponRedemption::create(['coupon_id' => $sub->coupon_id, 'user_id' => $sub->user_id, 'subscription_id' => $sub->id, 'created_at' => now()]);
        $coupon?->increment('times_redeemed');
        $sub->forceFill(['coupon_cycles_remaining' => $coupon?->cycles()])->save();
    }

    /** invoice.created and invoice.paid and invoice.payment_failed. */
    public function invoice(array $data, string $eventType, Carbon $eventAt): bool
    {
        // Bachs may wrap the object; flatten once.
        $obj = $data['data']['object'] ?? $data;
        $amt = $obj['amount'] ?? $obj['total'] ?? null;

        $sub = $this->locate([
            'subscription_id' => $obj['subscription']['subscription_id']
                ?? $obj['subscription_id']
                ?? null,
            'metadata' => $obj['metadata'] ?? [],
        ]);

        $user = $sub
            ? User::find($sub->user_id)
            : User::where('bachs_customer_id', $obj['customer']['customer_id'] ?? $obj['customer_id'] ?? '')->first();

        if (! $user) {
            throw new \RuntimeException('No customer found for invoice '.($obj['invoice_id'] ?? '?').'.');
        }

        return DB::transaction(function () use ($obj, $amt, $eventType, $sub, $user, $eventAt) {
            $invoice = Invoice::firstOrNew(['bachs_invoice_id' => $obj['invoice_id']]);
            $wasPaid = $invoice->status === 'paid';

            // Money::cents handles both "12.34" and 1234 if you make it aware,
            // but to be safe: if the gateway sends a decimal string, cents() converts;
            // if it sends an integer already in cents, do NOT convert twice.
            $isMinor = isset($obj['amount_in_cents']) || ($obj['currency'] ?? null && is_int($amt));

            $total = $isMinor ? (int) $amt : Money::cents($amt ?? 0);
            $paid  = $isMinor
                ? (int) ($obj['amount_paid_in_cents'] ?? $amt ?? 0)
                : Money::cents($obj['amount_paid'] ?? $obj['total'] ?? $amt ?? 0);
            $sub_  = $isMinor
                ? (int) ($obj['subtotal_in_cents'] ?? $total)
                : Money::cents($obj['subtotal'] ?? $obj['amount'] ?? $amt ?? 0);

            $invoice->fill([
                'user_id'           => $user->id,
                'subscription_id'   => $sub?->id ?? $invoice->subscription_id,
                'bachs_charge_id'   => $obj['charge']['id'] ?? $obj['charge_id'] ?? $invoice->bachs_charge_id,
                'status'            => $eventType === 'invoice.paid'
                                        ? 'paid'
                                        : ($wasPaid ? 'paid' : ($obj['status'] ?? 'open')),
                'currency'          => $obj['currency'] ?? 'USD',
                'subtotal_cents'    => $sub_,
                'total_cents'       => $total,
                'amount_paid_cents' => $paid,
                'period_start'      => $this->ts($obj['period_start'] ?? null),
                'period_end'        => $this->ts($obj['period_end'] ?? null),
            ]);

            if ($eventType === 'invoice.paid' && ! $invoice->paid_at) {
                $invoice->paid_at = $eventAt;
            }

            $invoice->save();

            if ($eventType === 'invoice.paid' && ! $wasPaid) {
                $this->afterPaid($invoice, $sub, $user);
            }

            // ... rest unchanged
        });
    }

    private function afterPaid(Invoice $invoice, ?Subscription $sub, User $user): void
    {
        if ($sub && $sub->status === 'past_due') {
            $sub->forceFill(['status' => 'active', 'past_due_since' => null])->save();
            SubscriptionEvent::create(['subscription_id' => $sub->id, 'type' => 'invoice.paid', 'from_status' => 'past_due', 'to_status' => 'active', 'created_at' => now()]);
        }

        if ($invoice->total_cents > 0) {
            if (! $invoice->number) {
                $n = DB::table('invoices')->whereNotNull('number')->lockForUpdate()->count() + 1;
                $invoice->number = 'PZ-'.date('Y').'-'.str_pad((string) $n, 6, '0', STR_PAD_LEFT);
                $invoice->save();
            }

            $paidBefore = Invoice::where('subscription_id', $sub?->id)->where('status', 'paid')->where('total_cents', '>', 0)->where('id', '!=', $invoice->id)->count();
            $ctx = ['value_cents' => $invoice->total_cents, 'currency' => $invoice->currency, 'order_id' => $invoice->bachs_invoice_id];

            if ($paidBefore === 0) {
                $this->tracking->track('subscription_started', $user, $ctx);
            }
            $this->tracking->track('purchase', $user, $ctx);

            BillingMail::send($user, 'receipt', [
                'plan' => $sub?->plan?->name, 'amount' => Money::usd($invoice->total_cents), 'number' => $invoice->number,
            ]);

            if ($sub && $sub->coupon_id && $sub->coupon_cycles_remaining !== null && $sub->coupon_cycles_remaining > 0) {
                $sub->decrement('coupon_cycles_remaining');
                if ($sub->fresh()->coupon_cycles_remaining === 0) {
                    try {
                        app(BillingService::class)->revertCoupon($sub->fresh());
                    } catch (\Throwable $e) {
                        report($e); // the hourly reconcile tries again
                    }
                }
            }
        }

        Entitlements::flush();
        SiteAvailability::refresh($user);
    }
}
