<?php

namespace App\Support;

use App\Models\Feature as FeatureModel;
use App\Models\FeatureOverride;
use App\Models\User;
use App\Services\Entitlements;
use Illuminate\Support\Facades\Cache;

/** Feature::enabled('store', $user). The same check runs in the UI, routes, jobs and the site renderer. */
class Feature
{
    private const CACHE_KEY = 'features.all.v2';

    private static ?array $rows = null;

    public static function flush(): void
    {
        self::$rows = null;
        Cache::forget(self::CACHE_KEY);
    }

    /** Plain attribute arrays go in the cache (never model objects), then become models again. */
    private static function load(): array
    {
        $raw = Cache::remember(
            self::CACHE_KEY,
            300,
            fn () => FeatureModel::all()->map(fn ($f) => $f->getAttributes())->values()->all()
        );

        return FeatureModel::hydrate($raw)->keyBy('key')->all();
    }

    private static function row(string $key): ?FeatureModel
    {
        self::$rows ??= self::load();

        return self::$rows[$key] ?? null;
    }

    /** @return array{enabled: bool, reason: ?string, message: ?string} reason: paused | retired | plan | revoked */
    public static function state(string $key, ?User $user = null): array
    {
        $row = self::row($key);

        if ($row && $row->status !== 'active') {
            $resume = $row->resume_at && $row->resume_at->isFuture();
            if ($row->status === 'retired' || $resume || $row->status === 'paused') {
                return ['enabled' => false, 'reason' => $row->status, 'message' => $row->pause_message ?: 'This feature is not available right now.'];
            }
        }

        if (! $user) {
            return ['enabled' => true, 'reason' => null, 'message' => null];
        }

        $override = FeatureOverride::where('user_id', $user->id)->where('kind', 'feature')->where('key', $key)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->latest()->first();

        if ($override && $override->enabled !== null) {
            return $override->enabled
                ? ['enabled' => true, 'reason' => null, 'message' => null]
                : ['enabled' => false, 'reason' => 'revoked', 'message' => 'This feature is switched off for your account.'];
        }

        $plan = Entitlements::planFor($user);
        $on = $plan && $row && $plan->features()->where('features.id', $row->id)->wherePivot('enabled', true)->exists();

        return $on
            ? ['enabled' => true, 'reason' => null, 'message' => null]
            : ['enabled' => false, 'reason' => 'plan', 'message' => 'Upgrade your plan to use this feature.'];
    }

    public static function enabled(string $key, ?User $user = null): bool
    {
        return self::state($key, $user)['enabled'];
    }
}