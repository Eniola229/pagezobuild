<?php

namespace App\Services;

use App\Models\SiteFile;
use App\Models\SiteMedia;
use App\Models\StudioItem;
use App\Models\User;

/** One answer to "how much storage is used and does this file fit the plan?". */
class StorageUsage
{
    public static function bytes(string $userId): int
    {
        return (int) SiteMedia::where('user_id', $userId)->sum('size_bytes')
            + (int) SiteFile::where('user_id', $userId)->sum('size_bytes')
            + (int) StudioItem::where('user_id', $userId)->sum('size_bytes');
    }

    /** Null when it fits, otherwise the message to show. */
    public static function refusal(User $user, int $size): ?string
    {
        $maxMb = max(1, PlanLimits::get($user, 'max_file_mb'));
        if ($size > $maxMb * 1048576) {
            return 'That file is bigger than your plan allows ('.$maxMb.' MB per file).';
        }
        $storageMb = PlanLimits::get($user, 'storage_mb');
        if (self::bytes($user->id) + $size > $storageMb * 1048576) {
            return 'Your storage is full ('.$storageMb.' MB on your plan). Delete some files or upgrade.';
        }

        return null;
    }
}
