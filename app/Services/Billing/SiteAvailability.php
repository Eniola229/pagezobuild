<?php

namespace App\Services\Billing;

use App\Models\Subscription;
use App\Models\User;

/**
 * Are this customer's published websites online?
 * Offline when the account is suspended, or when a paid plan ended because renewals
 * kept failing (or the grace period ran out). Online again as soon as a payment goes through.
 * Phase 2 reads users.sites_offline_at in the site renderer.
 */
class SiteAvailability
{
    public static function shouldBeOffline(User $user): bool
    {
        if ($user->isSuspended()) {
            return true;
        }

        $subs = $user->subscriptions()->where('source', 'bachs')->latest()->get();

        if ($subs->contains(fn (Subscription $s) => $s->grantsAccess())) {
            return false;
        }

        $latest = $subs->first();

        return $latest !== null && in_array($latest->status, ['expired', 'unpaid', 'past_due'], true);
    }

    /** Re-checks and, when the state changed, records it and emails the customer once. */
    public static function refresh(User $user): void
    {
        $offline = self::shouldBeOffline($user);

        if ($offline && ! $user->sites_offline_at) {
            $user->forceFill(['sites_offline_at' => now()])->save();
            if (! $user->isSuspended()) {
                BillingMail::send($user, 'sites_offline');
            }
        } elseif (! $offline && $user->sites_offline_at) {
            $user->forceFill(['sites_offline_at' => null])->save();
            BillingMail::send($user, 'sites_online');
        }
    }
}
