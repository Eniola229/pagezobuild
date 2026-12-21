<?php

namespace App\Services\Ai;

use App\Models\AiUsage;
use App\Models\User;
use App\Services\PlanLimits;
use Illuminate\Support\Facades\DB;

/**
 * Credits and spend safety. Every AI call reserves credits inside one DB
 * transaction BEFORE it runs, spends what was actually used, and refunds
 * automatically when the call fails. Monthly USD spend caps and the global
 * kill switch are checked here too.
 *
 * Monthly counters come from the ai_usage rows of the current month
 * (month_key = 2026-12), so nothing extra needs to be maintained.
 */
class CreditLedger
{
    /**
     * Plan limits that count uses, not credits: "3 ads videos", "10 flyers", "200 chat messages".
     * One use is always 1 against these, whatever credit cost the model has.
     * Only ai_credits_month is measured in credits.
     */
    public const COUNTED_LIMITS = ['promo_videos_month', 'flyers_month', 'storefront_chat_messages_month', 'demo_videos_month', 'demo_ai_edits_month'];

    /** @throws CreditsUnavailable when the customer is out of credits, over a cap, or AI is paused */
    public static function reserve(User $user, string $role, int $credits, int $estimatedMicroUsd, string $summary, ?string $siteId = null): AiUsage
    {
        if (self::killed()) {
            throw new CreditsUnavailable('AI is switched off right now. Please try again later.');
        }

        $feature = config('ai.roles.'.$role.'.feature', $role);
        $limitKey = config('ai.roles.'.$role.'.limit', 'ai_credits_month');

        if (! \App\Support\Feature::enabled($feature, $user)) {
            throw new CreditsUnavailable('This AI feature is not on your plan. Upgrade to use it.');
        }

        // A video or a flyer is one use of its monthly allowance; only AI credits are spent by cost.
        $needed = in_array($limitKey, self::COUNTED_LIMITS, true) ? 1 : $credits;

        $state = self::state($user, $limitKey);
        if ($state['remaining'] < $needed) {
            throw new CreditsUnavailable('You have used all your '.$state['label'].' for this month ('.$state['used'].' of '.$state['limit'].' used).');
        }

        if ($estimatedMicroUsd > 0) {
            if (self::spendCapped($estimatedMicroUsd)) {
                throw new CreditsUnavailable('The platform has reached its AI spending limit for now. Please try again later.');
            }
        }

        return DB::transaction(function () use ($user, $role, $credits, $needed, $limitKey, $estimatedMicroUsd, $summary, $siteId) {
            // Guard against two concurrent requests spending the last credit (or the last video or flyer).
            $used = self::monthlyUsed($user, $limitKey);
            $limit = PlanLimits::get($user, $limitKey);
            if ($used + $needed > $limit) {
                throw new CreditsUnavailable('You have used all your '.self::state($user, $limitKey)['label'].' for this month.');
            }

            return AiUsage::create([
                'user_id' => $user->id, 'site_id' => $siteId, 'role' => $role, 'status' => 'reserved',
                'credits_reserved' => $credits, 'credits_spent' => 0, 'usd_micro_cost' => $estimatedMicroUsd,
                'summary' => mb_substr($summary, 0, 190), 'month_key' => now()->format('Y-m'),
                'started_at' => now(),
            ]);
        });
    }

    /** A call succeeded: record real token counts and cost, and spend the credits. */
    public static function charge(AiUsage $usage, int $credits, int $tokensIn, int $tokensOut, int $microUsd): void
    {
        $usage->forceFill([
            'status' => 'success', 'credits_spent' => $credits, 'tokens_in' => $tokensIn, 'tokens_out' => $tokensOut,
            'usd_micro_cost' => $microUsd, 'finished_at' => now(),
        ])->save();
    }

    /** A call failed or returned nothing usable: credits go back, nothing is spent. */
    public static function refund(AiUsage $usage, string $error): void
    {
        $usage->forceFill([
            'status' => 'failed', 'credits_spent' => 0, 'error' => mb_substr($error, 0, 6000), 'finished_at' => now(),
        ])->save();
    }

    public static function killed(): bool
    {
        return \App\Models\Setting::bool('ai.kill_switch', (bool) config('ai.defaults.kill_switch'));
    }

    /** @return array{used:int, limit:int, remaining:int, label:string} */
    public static function state(User $user, string $limitKey = 'ai_credits_month'): array
    {
        $limit = PlanLimits::get($user, $limitKey);
        $used = self::monthlyUsed($user, $limitKey);

        return [
            'used' => $used,
            'limit' => $limit,
            'remaining' => max(0, $limit - $used),
            'label' => match ($limitKey) {
                'promo_videos_month' => 'ads videos',
                'flyers_month' => 'flyers',
                'demo_videos_month' => 'demo videos',
                'demo_ai_edits_month' => 'AI demo edits',
                'storefront_chat_messages_month' => 'storefront chat messages',
                default => 'AI credits',
            },
        ];
    }

    public static function monthlyUsed(User $user, string $limitKey = 'ai_credits_month'): int
    {
        $roleFor = fn () => match ($limitKey) {
            'promo_videos_month' => 'video_promo',
            'flyers_month' => 'flyer_generator',
            'demo_videos_month' => 'screen_demo',
            'demo_ai_edits_month' => 'demo_editor',
            'storefront_chat_messages_month' => 'storefront_assistant',
            default => null,
        };

        $q = AiUsage::where('user_id', $user->id)->where('status', 'success')->where('month_key', now()->format('Y-m'));
        if ($role = $roleFor()) {
            $q->where('role', $role);
        } else {
            // ai_credits_month counts everything except the per-feature counters above.
            $q->whereNotIn('role', ['video_promo', 'flyer_generator', 'storefront_assistant', 'screen_demo', 'demo_editor']);
        }

        // Videos, flyers and chat messages are counted one per successful use.
        if (in_array($limitKey, self::COUNTED_LIMITS, true)) {
            return (int) $q->count();
        }

        return (int) $q->sum('credits_spent');
    }

    /** True when adding $microUsd would cross the daily or monthly USD cap (settings). */
    public static function spendCapped(int $microUsd): bool
    {
        $dailyCap = (int) round(((float) (\App\Models\Setting::get('ai.daily_usd_cap', config('ai.defaults.daily_usd_cap')))) * 1_000_000);
        $monthlyCap = (int) round(((float) (\App\Models\Setting::get('ai.monthly_usd_cap', config('ai.defaults.monthly_usd_cap')))) * 1_000_000);

        $day = AiUsage::where('status', 'success')->where('created_at', '>=', now()->startOfDay())->sum('usd_micro_cost');
        $month = AiUsage::where('status', 'success')->where('month_key', now()->format('Y-m'))->sum('usd_micro_cost');

        return ($dailyCap > 0 && $day + $microUsd > $dailyCap) || ($monthlyCap > 0 && $month + $microUsd > $monthlyCap);
    }

    /** Dashboard meter. */
    public static function summary(User $user): array
    {
        return [
            'credits' => self::state($user),
            'videos' => self::state($user, 'promo_videos_month'),
            'flyers' => self::state($user, 'flyers_month'),
        ];
    }

    /** Plans list for Admin > Plans (AI limits the owner can edit). */
    public static function planKeys(): array
    {
        return ['ai_credits_month', 'promo_videos_month', 'flyers_month', 'storefront_chat_messages_month', 'demo_videos_month', 'demo_ai_edits_month'];
    }
}

class CreditsUnavailable extends \RuntimeException
{
}
