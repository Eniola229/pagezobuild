<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\CouponPrice;
use App\Models\Plan;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index()
    {
        $this->authorize('coupons.manage');

        return view('admin.coupons.index', ['coupons' => Coupon::latest()->get()]);
    }

    public function create()
    {
        $this->authorize('coupons.manage');

        return view('admin.coupons.form', ['coupon' => new Coupon(['duration' => 'once', 'is_active' => true]), 'plans' => $this->paidPlans(), 'prices' => collect()]);
    }

    public function store(Request $request)
    {
        $this->authorize('coupons.manage');

        return $this->save($request, new Coupon(), 'coupon.created');
    }

    public function edit(Coupon $coupon)
    {
        $this->authorize('coupons.manage');

        return view('admin.coupons.form', [
            'coupon' => $coupon, 'plans' => $this->paidPlans(),
            'prices' => $coupon->prices()->get()->keyBy(fn ($p) => $p->plan_id.'|'.$p->interval),
        ]);
    }

    public function update(Request $request, Coupon $coupon)
    {
        $this->authorize('coupons.manage');

        return $this->save($request, $coupon, 'coupon.updated');
    }

    public function destroy(Coupon $coupon)
    {
        $this->authorize('coupons.manage');

        if ($coupon->times_redeemed > 0) {
            $coupon->update(['is_active' => false]);
            AuditLogger::log('coupon.deactivated', $coupon);

            return back()->with('status', 'This coupon was used, so it was switched off instead of deleted.');
        }

        $coupon->prices()->delete();
        AuditLogger::log('coupon.deleted', $coupon);
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('status', 'Coupon deleted.');
    }

    private function paidPlans()
    {
        return Plan::where('is_free', false)->orderBy('sort_order')->get();
    }

    private function save(Request $request, Coupon $coupon, string $action)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', 'in:percent,fixed'],
            'percent_off' => ['nullable', 'integer', 'min:1', 'max:100'],
            'amount_off' => ['nullable', 'numeric', 'min:0.01'],
            'duration' => ['required', 'in:once,repeating,forever'],
            'duration_cycles' => ['nullable', 'integer', 'min:1', 'max:60'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'plan_ids' => ['array'], 'plan_ids.*' => ['uuid'],
            'prod' => ['array'], 'prod.*' => ['array'], 'prod.*.*' => ['nullable', 'string', 'max:80', 'starts_with:prod_'],
        ], ['prod.*.*.starts_with' => 'Bachs product ids start with prod_.']);

        if ($data['kind'] === 'percent' && empty($data['percent_off'])) {
            return back()->withInput()->withErrors(['percent_off' => 'Enter the percentage.']);
        }
        if ($data['kind'] === 'fixed' && empty($data['amount_off'])) {
            return back()->withInput()->withErrors(['amount_off' => 'Enter the amount in USD.']);
        }
        if ($data['duration'] === 'repeating' && empty($data['duration_cycles'])) {
            return back()->withInput()->withErrors(['duration_cycles' => 'How many payments should the discount last?']);
        }

        $coupon->fill([
            'code' => $data['code'], 'name' => $data['name'],
            'percent_off' => $data['kind'] === 'percent' ? $data['percent_off'] : null,
            'amount_off_cents' => $data['kind'] === 'fixed' ? (int) round($data['amount_off'] * 100) : null,
            'duration' => $data['duration'],
            'duration_cycles' => $data['duration'] === 'repeating' ? $data['duration_cycles'] : null,
            'starts_at' => $data['starts_at'] ?? null, 'ends_at' => $data['ends_at'] ?? null,
            'max_redemptions' => $data['max_redemptions'] ?? null,
            'plan_ids' => $data['plan_ids'] ?? null ?: null,
            'stackable' => $request->boolean('stackable'),
            'is_active' => $request->boolean('is_active'),
        ])->save();

        foreach ($this->paidPlans() as $plan) {
            foreach (['month', 'year'] as $interval) {
                $normal = $request->input("prod.{$plan->id}.{$interval}");
                $trial = $request->input("prod.{$plan->id}.{$interval}_trial");
                if ($normal || $trial) {
                    CouponPrice::updateOrCreate(
                        ['coupon_id' => $coupon->id, 'plan_id' => $plan->id, 'interval' => $interval],
                        ['bachs_product_id' => $normal ?: null, 'bachs_trial_product_id' => $trial ?: null]
                    );
                } else {
                    CouponPrice::where(['coupon_id' => $coupon->id, 'plan_id' => $plan->id, 'interval' => $interval])->delete();
                }
            }
        }

        AuditLogger::log($action, $coupon, [], $coupon->only(['code', 'percent_off', 'amount_off_cents', 'duration', 'is_active']));

        return redirect()->route('admin.coupons.edit', $coupon)->with('status', 'Coupon saved.');
    }
}
