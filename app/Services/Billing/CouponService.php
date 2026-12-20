<?php

namespace App\Services\Billing;

use App\Models\Coupon;
use App\Models\CouponPrice;
use App\Models\Plan;
use App\Models\User;

/**
 * Coupons are checked here. Bachs does not take discounts on subscription checkouts,
 * so each coupon points at a pre-made Bachs product with the discounted price
 * (see Admin > Coupons). After the discount cycles are used up we switch the
 * subscription back to the normal product.
 */
class CouponService
{
    public function check(string $code, Plan $plan, string $interval, User $user, bool $wantsTrial): Coupon
    {
        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if (! $coupon || ! $coupon->is_active) {
            throw new CouponException('This code is not valid.');
        }
        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            throw new CouponException('This code is not active yet.');
        }
        if ($coupon->ends_at && $coupon->ends_at->isPast()) {
            throw new CouponException('This code has expired.');
        }
        if ($coupon->max_redemptions !== null && $coupon->times_redeemed >= $coupon->max_redemptions) {
            throw new CouponException('This code has been used up.');
        }
        if ($coupon->plan_ids && ! in_array($plan->id, $coupon->plan_ids, true)) {
            throw new CouponException('This code does not work on the '.$plan->name.' plan.');
        }
        if ($coupon->redemptionsBy($user) > 0) {
            throw new CouponException('You have already used this code.');
        }
        if ($interval === 'year' && $plan->hasYearlyDiscount() && ! $coupon->stackable) {
            throw new CouponException('This code cannot be combined with the yearly discount. Choose monthly billing to use it.');
        }

        $price = CouponPrice::where('coupon_id', $coupon->id)->where('plan_id', $plan->id)->where('interval', $interval)->first();
        $product = $price ? ($wantsTrial ? $price->bachs_trial_product_id : $price->bachs_product_id) : null;

        if (! $product) {
            throw new CouponException($wantsTrial
                ? 'This code cannot be used together with the free trial yet.'
                : 'This code does not work for this plan and billing period.');
        }

        return $coupon;
    }

    public function productId(Coupon $coupon, Plan $plan, string $interval, bool $trial): ?string
    {
        $price = CouponPrice::where('coupon_id', $coupon->id)->where('plan_id', $plan->id)->where('interval', $interval)->first();

        return $price ? ($trial ? $price->bachs_trial_product_id : $price->bachs_product_id) : null;
    }
}
