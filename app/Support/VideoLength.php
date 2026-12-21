<?php

namespace App\Support;

use App\Models\User;
use App\Services\PlanLimits;

/** Longest video a person may make, in seconds. Set per plan in Admin > Plans; 0 means the platform maximum. */
class VideoLength
{
    public static function ad(User $user): int
    {
        return self::max($user, 'ad_video_max_seconds', 'ad');
    }

    public static function demo(User $user): int
    {
        return self::max($user, 'demo_max_seconds', 'demo');
    }

    private static function max(User $user, string $limit, string $type): int
    {
        $ceiling = (int) config('pagezo_video.'.$type.'_max_seconds');
        $set = PlanLimits::get($user, $limit);

        return $set > 0 ? max((int) config('pagezo_video.'.$type.'_min_seconds'), min($set, $ceiling)) : $ceiling;
    }
}
