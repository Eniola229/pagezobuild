<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;

/** Which plan does this customer have right now? One place answers it. */
class Entitlements
{
    private static array $subs = [];

    public static function flush(): void
    {
        self::$subs = [];
        \App\Support\Feature::flush();
    }

    /** The subscription that currently grants a plan, or null. */
    public static function subscriptionFor(User $user): ?Subscription
    {
        if (! array_key_exists($user->id, self::$subs)) {
            self::$subs[$user->id] = $user->subscriptions()->with('plan')->latest()->get()
                ->first(fn (Subscription $s) => $s->grantsAccess());
        }

        return self::$subs[$user->id];
    }

    /** The plan in force: the paid plan, otherwise the Free plan. */
    public static function planFor(User $user): ?Plan
    {
        return self::subscriptionFor($user)?->plan ?? self::freePlan();
    }

    public static function freePlan(): ?Plan
    {
        return Plan::where('is_free', true)->where('is_active', true)->orderBy('sort_order')->first();
    }
}
