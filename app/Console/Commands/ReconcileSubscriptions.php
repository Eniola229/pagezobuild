<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\Billing\BachsClient;
use App\Services\Billing\BillingService;
use App\Services\Billing\SiteAvailability;
use App\Services\Billing\SubscriptionSync;
use Illuminate\Console\Command;

class ReconcileSubscriptions extends Command
{
    protected $signature = 'subscriptions:reconcile';

    protected $description = 'Compares our subscriptions with Bachs, takes sites offline after the grace period, tidies up';

    public function handle(BachsClient $bachs, SubscriptionSync $sync, BillingService $billing): int
    {
        Subscription::where('status', 'pending')->where('created_at', '<', now()->subDays(2))->delete();

        if ($bachs->configured()) {
            foreach (Subscription::where('source', 'bachs')->whereNotNull('bachs_subscription_id')->whereIn('status', ['trialing', 'active', 'past_due'])->limit(200)->get() as $sub) {
                try {
                    $data = $bachs->getSubscription($sub->bachs_subscription_id);
                    $sync->apply($data['data'] ?? $data, now(), 'reconcile');
                } catch (\Throwable $e) {
                    logger()->warning('Reconcile failed for '.$sub->id.': '.$e->getMessage());
                }
            }
        }

        // A coupon whose cycles ran out but whose price was not switched back yet.
        foreach (Subscription::where('source', 'bachs')->where('coupon_cycles_remaining', 0)->limit(100)->get() as $sub) {
            $billing->revertCoupon($sub);
        }

        // Past-due subscriptions: once the grace period is over, sites go offline.
        foreach (Subscription::with('user')->where('status', 'past_due')->get() as $sub) {
            if ($sub->user) {
                SiteAvailability::refresh($sub->user);
            }
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
