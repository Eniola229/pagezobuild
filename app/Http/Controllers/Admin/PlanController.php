<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feature as FeatureModel;
use App\Models\Plan;
use App\Services\AuditLogger;
use App\Services\Entitlements;
use App\Support\Feature;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function index()
    {
        $this->authorize('plans.view');

        $plans = Plan::orderBy('sort_order')->get();
        $counts = \App\Models\Subscription::whereIn('status', ['trialing', 'active', 'past_due'])->selectRaw('plan_id, count(*) c')->groupBy('plan_id')->pluck('c', 'plan_id');

        return view('admin.plans.index', compact('plans', 'counts'));
    }

    public function create()
    {
        $this->authorize('plans.edit');

        return view('admin.plans.form', ['plan' => new Plan(['sort_order' => (int) Plan::max('sort_order') + 1, 'yearly_discount_percent' => 20, 'is_active' => true, 'limits' => []]), 'features' => FeatureModel::orderBy('name')->get(), 'on' => []]);
    }

    public function store(Request $request)
    {
        $this->authorize('plans.edit');
        $plan = new Plan();

        return $this->save($request, $plan, 'plan.created');
    }

    public function edit(Plan $plan)
    {
        $this->authorize('plans.view');

        return view('admin.plans.form', ['plan' => $plan, 'features' => FeatureModel::orderBy('name')->get(), 'on' => $plan->features()->wherePivot('enabled', true)->pluck('features.id')->all()]);
    }

    public function update(Request $request, Plan $plan)
    {
        $this->authorize('plans.edit');

        return $this->save($request, $plan, 'plan.updated');
    }

    public function destroy(Plan $plan)
    {
        $this->authorize('plans.edit');

        if (\App\Models\Subscription::where('plan_id', $plan->id)->whereIn('status', ['trialing', 'active', 'past_due'])->exists()) {
            return back()->with('error', 'People are subscribed to this plan. Switch it off instead, or move them first.');
        }

        AuditLogger::log('plan.deleted', $plan);
        $plan->delete();
        Feature::flush();

        return redirect()->route('admin.plans.index')->with('status', 'Plan deleted.');
    }

    private function save(Request $request, Plan $plan, string $action)
    {
        $limitKeys = array_keys(config('billing.limits'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'slug' => ['nullable', 'string', 'max:60', Rule::unique('plans', 'slug')->ignore($plan->id)],
            'badge' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'monthly_price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'yearly_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'yearly_discount_percent' => ['required', 'integer', 'min:0', 'max:90'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:90'],
            'limits' => ['array'],
            'limits.*' => ['nullable', 'integer', 'min:0'],
            'features' => ['array'],
            'features.*' => ['uuid'],
            'bachs_monthly_product_id' => ['nullable', 'string', 'max:80', 'starts_with:prod_'],
            'bachs_monthly_trial_product_id' => ['nullable', 'string', 'max:80', 'starts_with:prod_'],
            'bachs_yearly_product_id' => ['nullable', 'string', 'max:80', 'starts_with:prod_'],
            'bachs_yearly_trial_product_id' => ['nullable', 'string', 'max:80', 'starts_with:prod_'],
        ], ['bachs_*.starts_with' => 'Bachs product ids start with prod_.']);

        $before = $plan->exists ? $plan->only(['name', 'monthly_price_cents', 'yearly_discount_percent', 'trial_days', 'is_active', 'limits']) : [];

        $limits = [];
        foreach ($limitKeys as $k) {
            $limits[$k] = (int) ($data['limits'][$k] ?? 0);
        }

        $plan->fill([
            'name' => $data['name'],
            'slug' => $data['slug'] ?: Str::slug($data['name']),
            'badge' => $data['badge'] ?? null,
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'],
            'is_active' => $request->boolean('is_active'),
            'is_free' => $request->boolean('is_free'),
            'monthly_price_cents' => (int) round($data['monthly_price'] * 100),
            'yearly_price_cents' => isset($data['yearly_price']) ? (int) round($data['yearly_price'] * 100) : null,
            'yearly_discount_percent' => $data['yearly_discount_percent'],
            'trial_days' => $data['trial_days'],
            'limits' => $limits,
            'bachs_monthly_product_id' => $data['bachs_monthly_product_id'] ?? null,
            'bachs_monthly_trial_product_id' => $data['bachs_monthly_trial_product_id'] ?? null,
            'bachs_yearly_product_id' => $data['bachs_yearly_product_id'] ?? null,
            'bachs_yearly_trial_product_id' => $data['bachs_yearly_trial_product_id'] ?? null,
        ])->save();

        $sync = [];
        foreach (FeatureModel::pluck('id') as $id) {
            $sync[$id] = ['enabled' => in_array($id, $data['features'] ?? [], true)];
        }
        $plan->features()->sync($sync);

        AuditLogger::log($action, $plan, $before, $plan->only(['name', 'monthly_price_cents', 'yearly_discount_percent', 'trial_days', 'is_active', 'limits']));
        Feature::flush();
        Entitlements::flush();

        return redirect()->route('admin.plans.edit', $plan)->with('status', 'Plan saved. A price change only applies to new subscribers.');
    }
}
