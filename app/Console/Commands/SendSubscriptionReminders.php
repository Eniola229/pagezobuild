<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\Billing\BillingMail;
use App\Support\Money;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SendSubscriptionReminders extends Command
{
    protected $signature = 'subscriptions:remind';

    protected $description = 'Trial-ending and upcoming-renewal emails (each is sent once)';

    public function handle(): int
    {
        $sent = 0;

        foreach (config('billing.reminders.trial_days_before') as $days) {
            foreach (Subscription::with(['user', 'plan'])->where('status', 'trialing')->whereNotNull('trial_ends_at')->whereBetween('trial_ends_at', [now()->addDays($days - 1)->addMinute(), now()->addDays($days)])->get() as $sub) {
                $sent += $this->once($sub, "trial_{$days}d", $sub->trial_ends_at->toDateString(), fn () => BillingMail::send($sub->user, 'trial_ending', [
                    'days' => $days, 'date' => Money::dateTime($sub->trial_ends_at), 'plan' => $sub->plan?->name]));
            }
        }

        foreach (config('billing.reminders.renewal_days_before') as $days) {
            foreach (Subscription::with(['user', 'plan'])->where('status', 'active')->where('source', 'bachs')->where('cancel_at_period_end', false)->whereNotNull('next_billed_at')
                ->whereBetween('next_billed_at', [now()->addDays($days - 1)->addMinute(), now()->addDays($days)])->get() as $sub) {
                $sent += $this->once($sub, "renewal_{$days}d", $sub->next_billed_at->toDateString(), fn () => BillingMail::send($sub->user, 'renewal', [
                    'days' => $days, 'date' => Money::dateTime($sub->next_billed_at), 'plan' => $sub->plan?->name, 'amount' => Money::usd($sub->amount_cents)]));
            }
        }

        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }

    private function once(Subscription $sub, string $kind, string $ref, \Closure $send): int
    {
        if (! $sub->user) {
            return 0;
        }

        $inserted = DB::table('subscription_reminders')->insertOrIgnore([
            'id' => (string) Str::uuid(), 'subscription_id' => $sub->id, 'kind' => $kind, 'period_ref' => $ref, 'created_at' => now(),
        ]);

        if ($inserted) {
            $send();
        }

        return (int) $inserted;
    }
}
