<?php

namespace App\Services\Billing;

use App\Mail\BillingNotice;
use App\Models\User;
use App\Support\Hosts;
use Illuminate\Support\Facades\Mail;

/** All billing emails: transactional, queued, plain words. */
class BillingMail
{
    public static function send(User $user, string $kind, array $c = []): void
    {
        $billing = Hosts::primaryUrl('app/billing');
        $plan = $c['plan'] ?? 'your plan';

        [$subject, $heading, $lines, $label, $url] = match ($kind) {
            'trial_ending' => ["Your free trial ends in {$c['days']} day(s)", 'Your free trial is ending soon', [
                "Your free trial of {$plan} ends on {$c['date']}. We will charge the card you saved then, unless you cancel before.",
                'You can cancel any time from the billing page.'], 'Open billing', $billing],
            'renewal' => ["Your {$plan} plan renews in {$c['days']} day(s)", 'Upcoming renewal', [
                "Your {$plan} plan renews on {$c['date']} for {$c['amount']}.",
                'Nothing to do if that is fine. To change or cancel, open the billing page.'], 'Open billing', $billing],
            'receipt' => ["Receipt {$c['number']}", 'Thanks, we got your payment', [
                "We received {$c['amount']} for {$plan}.",
                "Your receipt number is {$c['number']}. You can download it from your billing history."], 'View billing history', $billing],
            'payment_failed' => ['Your payment did not go through', 'We could not take your payment', [
                "The latest payment for {$plan} failed. We will try again automatically.",
                'To fix it now, update your card on the billing page. Your websites stay online while we retry, but they will go offline if the payment keeps failing.'], 'Update my card', $billing],
            'cancelled' => ['Your subscription is cancelled', 'Your subscription is cancelled', [
                "Your {$plan} subscription has ended. You are now on the Free plan. Nothing was deleted.",
                'You can subscribe again any time.'], 'See plans', $billing],
            'expired' => ['Your plan has expired', 'Your plan has expired', [
                "We could not collect the payment for {$plan}, so the plan has ended.",
                'Your websites are offline. Nothing was deleted. They come back as soon as a payment goes through.'], 'Pay now', $billing],
            'sites_offline' => ['Your websites are offline', 'Your websites are offline', [
                'Your websites are temporarily unavailable because of a billing problem or a suspended account.',
                'Nothing was deleted. They return automatically when it is sorted out.'], 'Open billing', $billing],
            'sites_online' => ['Your websites are back online', 'Your websites are back online', [
                'Your payment went through, so your websites are online again.'], null, null],
        };

        Mail::to($user->email)->queue(new BillingNotice($subject, $heading, $lines, $label, $url));
    }
}
