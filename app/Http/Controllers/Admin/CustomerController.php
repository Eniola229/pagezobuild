<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AccountReinstatedMail;
use App\Mail\AccountSuspendedMail;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\FeatureOverride;
use App\Models\Plan;
use App\Services\Billing\BillingException;
use App\Services\Billing\BillingService;
use App\Services\Entitlements;
use App\Support\Hosts;

class CustomerController extends Controller
{
    private const SORTS = ['name', 'email', 'created_at', 'last_login_at', 'status'];

    public function index(Request $request)
    {
        $this->authorize('customers.view');

        $query = $this->filtered($request);

        if ($request->query('export') === 'csv') {
            $this->authorize('reports.export');

            return Csv::download('customers-'.now()->format('Y-m-d').'.csv',
                ['Name', 'Email', 'Country', 'Currency', 'Status', 'Email confirmed', 'Joined', 'Last login'],
                $query->lazy(500)->map(fn (User $u) => [
                    $u->name, $u->email, $u->country, $u->display_currency, $u->status,
                    $u->email_verified_at ? 'yes' : 'no', $u->created_at->toDateTimeString(), $u->last_login_at?->toDateTimeString(),
                ])
            );
        }

        return view('admin.customers.index', [
            'customers' => $query->paginate(25)->withQueryString(),
            'stats' => [
                'All customers' => User::count(),
                'Active' => User::where('status', 'active')->count(),
                'Suspended' => User::where('status', 'suspended')->count(),
                'Email not confirmed' => User::whereNull('email_verified_at')->count(),
            ],
        ]);
    }

    public function show(User $customer)
    {
        $this->authorize('customers.view');

        return view('admin.customers.show', [
            'customer' => $customer,
            'subscription' => Entitlements::subscriptionFor($customer) ?? $customer->subscriptions()->with('plan')->where('status', '!=', 'pending')->latest()->first(),
            'plans' => Plan::orderBy('sort_order')->get(),
            'overrides' => FeatureOverride::where('user_id', $customer->id)->latest()->get(),
            'invoices' => \App\Models\Invoice::where('user_id', $customer->id)->latest()->limit(10)->get(),
            'activity' => AuditLog::where(fn ($q) => $q->where('subject_id', $customer->id)->orWhere('actor_id', $customer->id))->latest('created_at')->limit(25)->get(),
        ]);
    }

    public function suspend(Request $request, User $customer)
    {
        $this->authorize('customers.suspend');
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        DB::transaction(function () use ($customer, $request) {
            $customer->forceFill(['status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => $request->reason, 'remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $customer->id)->delete();
            AuditLogger::log('customer.suspended', $customer, ['status' => 'active'], ['status' => 'suspended'], $request->reason);
        });

        Mail::to($customer->email)->queue(new AccountSuspendedMail($customer->name, $request->reason));

        return back()->with('status', 'Customer suspended, signed out, and emailed the reason.');
    }

    public function reactivate(User $customer)
    {
        $this->authorize('customers.suspend');

        $customer->forceFill(['status' => 'active', 'suspended_at' => null, 'suspension_reason' => null])->save();
        AuditLogger::log('customer.reactivated', $customer, ['status' => 'suspended'], ['status' => 'active']);

        Mail::to($customer->email)->queue(new AccountReinstatedMail($customer->name));

        return back()->with('status', 'Customer is active again.');
    }

    private function filtered(Request $request)
    {
        $sort = in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        return User::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.addcslashes($request->query('q'), '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when(in_array($request->query('status'), ['active', 'suspended'], true), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->orderBy($sort, $dir);
    }

    public function grantPlan(Request $request, User $customer, BillingService $billing)
    {
        $this->authorize('customers.edit_plan');
        $data = $request->validate(['plan_id' => ['required', 'uuid'], 'until' => ['nullable', 'date', 'after:today']]);
        $plan = Plan::findOrFail($data['plan_id']);

        $billing->grantComplimentary($customer, $plan, isset($data['until']) ? \Illuminate\Support\Carbon::parse($data['until'])->endOfDay() : null);
        AuditLogger::log('customer.plan_granted', $customer, [], ['plan' => $plan->slug, 'until' => $data['until'] ?? null]);

        return back()->with('status', $plan->name.' plan given without payment.');
    }

    public function extendTrial(Request $request, User $customer, BillingService $billing)
    {
        $this->authorize('customers.edit_plan');
        $data = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:90']]);
        $sub = Entitlements::subscriptionFor($customer);

        if (! $sub || $sub->status !== 'trialing' || ! $sub->trial_ends_at) {
            return back()->with('error', 'This customer is not on a free trial.');
        }

        try {
            $billing->extendTrial($sub, $sub->trial_ends_at->copy()->addDays($data['days']));
        } catch (BillingException $e) {
            return back()->with('error', $e->getMessage());
        }

        AuditLogger::log('customer.trial_extended', $customer, [], ['days' => $data['days']]);

        return back()->with('status', 'Trial extended by '.$data['days'].' day(s). It updates here when Bachs confirms.');
    }

    public function storeOverride(Request $request, User $customer)
    {
        $this->authorize('features.manage');
        $data = $request->validate([
            'kind' => ['required', 'in:feature,limit'],
            'feature_key' => ['nullable', 'string'], 'limit_key' => ['nullable', 'string'],
            'action' => ['nullable', 'in:grant,revoke'], 'limit_value' => ['nullable', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:500'], 'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        if ($data['kind'] === 'feature') {
            abort_unless(isset(config('billing.features')[$data['feature_key'] ?? '']) && ! empty($data['action']), 422);
            $row = ['key' => $data['feature_key'], 'enabled' => $data['action'] === 'grant', 'limit_value' => null];
        } else {
            abort_unless(isset(config('billing.limits')[$data['limit_key'] ?? '']) && isset($data['limit_value']), 422);
            $row = ['key' => $data['limit_key'], 'enabled' => null, 'limit_value' => $data['limit_value']];
        }

        $override = FeatureOverride::create($row + [
            'user_id' => $customer->id, 'kind' => $data['kind'], 'reason' => $data['reason'],
            'expires_at' => $data['expires_at'] ?? null, 'admin_id' => $request->user('admin')->id,
        ]);

        AuditLogger::log('customer.override_added', $customer, [], $override->only(['kind', 'key', 'enabled', 'limit_value']), $data['reason']);
        Entitlements::flush();

        return back()->with('status', 'Override saved. It applies right away.');
    }

    public function destroyOverride(User $customer, FeatureOverride $override)
    {
        $this->authorize('features.manage');
        abort_unless($override->user_id === $customer->id, 404);

        AuditLogger::log('customer.override_removed', $customer, $override->only(['kind', 'key']), []);
        $override->delete();
        Entitlements::flush();

        return back()->with('status', 'Override removed.');
    }

    public function impersonate(Request $request, User $customer)
    {
        $this->authorize('customers.impersonate');
        abort_if($customer->isSuspended(), 422, 'This customer is suspended.');

        $token = Str::random(64);
        $admin = $request->user('admin');
        Cache::put('impersonate.'.$token, ['user_id' => $customer->id, 'admin_label' => $admin->name], 120);
        AuditLogger::log('customer.impersonation_requested', $customer);

        return redirect()->away(Hosts::primaryUrl('impersonate/'.$token));
    }
}
