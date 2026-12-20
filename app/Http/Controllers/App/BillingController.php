<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Billing\BillingException;
use App\Services\Billing\BillingService;
use App\Services\Entitlements;
use App\Services\ExchangeRates;
use App\Services\PlanLimits;
use App\Support\Brand;
use App\Support\Money;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(private readonly BillingService $billing)
    {
    }

    public function index(Request $request, ExchangeRates $rates)
    {
        $user = $request->user();
        $interval = $request->query('interval') === 'year' ? 'year' : 'month';

        $current = $user->subscriptions()->with('plan')->where('status', '!=', 'pending')->latest()->get()
            ->first(fn (Subscription $s) => $s->isLive() || $s->grantsAccess());

        return view('app.billing', [
            'user' => $user,
            'current' => $current,
            'plan' => Entitlements::planFor($user),
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            'interval' => $interval,
            'rates' => $rates,
            'invoices' => $user->id ? Invoice::where('user_id', $user->id)->latest()->limit(24)->get() : collect(),
            'trialFor' => fn (Plan $p) => $this->billing->trialApplies($user, $p, $interval),
            'limits' => collect(config('billing.limits'))->map(fn ($meta, $key) => [$meta[0], $meta[1], PlanLimits::get($user, $key)]),
            'live' => $this->billing->hasLiveSubscription($user),
        ]);
    }

        /** Pricing page links land here (GET). Goes straight to the Bachs checkout for the plan. */
    public function start(Request $request, string $slug)
    {
        $plan = Plan::where('is_active', true)->where('slug', $slug)->firstOrFail();
        $interval = $request->query('interval') === 'year' ? 'year' : 'month';

        if ($plan->is_free) {
            return redirect()->route('app.dashboard');
        }

        try {
            $url = $this->billing->startCheckout(
                $request->user(),
                $plan,
                $interval,
                filled($request->query('coupon')) ? (string) $request->query('coupon') : null
            );
        } catch (BillingException $e) {
            return redirect()->route('app.billing', ['interval' => $interval])->with('error', $e->getMessage());
        }

        $request->user()->forceFill(['plan_chosen_at' => $request->user()->plan_chosen_at ?? now()])->save();

        return redirect()->away($url);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'plan_id' => ['required', 'uuid'],
            'interval' => ['required', 'in:month,year'],
            'coupon' => ['nullable', 'string', 'max:40'],
        ]);

        $plan = Plan::where('is_active', true)->findOrFail($data['plan_id']);

        try {
            $url = $this->billing->startCheckout($request->user(), $plan, $data['interval'], $data['coupon'] ?? null);
        } catch (BillingException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $request->user()->forceFill(['plan_chosen_at' => $request->user()->plan_chosen_at ?? now()])->save();

        return redirect()->away($url);
    }

    /** Where Bachs sends the customer after paying. Webhooks are the truth, so we wait for them. */
    public function returned(Request $request)
    {
        return view('app.billing-return');
    }

    public function status(Request $request)
    {
        $sub = $request->user()->subscriptions()->where('source', 'bachs')->latest()->first();
        $state = ! $sub ? 'none' : (in_array($sub->status, ['trialing', 'active'], true) ? 'ready' : ($sub->status === 'pending' ? 'waiting' : $sub->status));

        return response()->json(['state' => $state]);
    }

    public function cancel(Request $request)
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:250']]);

        $sub = Entitlements::subscriptionFor($request->user());
        abort_unless($sub && $sub->user_id === $request->user()->id, 404);

        try {
            $this->billing->cancel($sub, $request->reason);
        } catch (BillingException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Your subscription will end on '.Money::dateTime($sub->current_period_end).'. You keep everything until then.');
    }

    public function change(Request $request)
    {
        $data = $request->validate(['plan_id' => ['required', 'uuid']]);
        $sub = Entitlements::subscriptionFor($request->user());
        abort_unless($sub && $sub->user_id === $request->user()->id, 404);

        try {
            $url = $this->billing->changePlan($sub, Plan::where('is_active', true)->findOrFail($data['plan_id']));
        } catch (BillingException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($url) {
            return redirect()->away($url); // pay the difference on Bachs
        }

        return back()->with('status', 'Your plan is changing. It shows here in a moment.');
    }

    public function portal(Request $request)
    {
        try {
            return redirect()->away($this->billing->portalUrl($request->user()));
        } catch (BillingException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function invoice(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id && $invoice->number, 404);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice->load('subscription.plan'),
            'user' => $request->user(),
            'brand' => Brand::name(),
            'company' => \App\Models\Setting::get('legal.company_name', Brand::name()),
            'address' => \App\Models\Setting::get('legal.address'),
        ]);

        return $pdf->download($invoice->number.'.pdf');
    }
}
