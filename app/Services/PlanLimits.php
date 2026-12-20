<?php

namespace App\Services;

use App\Models\FeatureOverride;
use App\Models\User;

/** Every plan limit is asked here. Code never checks plan names. */
class PlanLimits
{
    public static function get(User $user, string $key): int
    {
        $override = FeatureOverride::where('user_id', $user->id)->where('kind', 'limit')->where('key', $key)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest()->first();

        if ($override && $override->limit_value !== null) {
            return (int) $override->limit_value;
        }

        return Entitlements::planFor($user)?->limit($key) ?? 0;
    }

    /** Can the customer add $adding more when they already have $current? */
    public static function allows(User $user, string $key, int $current, int $adding = 1): bool
    {
        return $current + $adding <= self::get($user, $key);
    }
}
