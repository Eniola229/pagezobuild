<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\Billing\BachsCatalog;
use App\Services\Billing\BillingService;
use App\Services\ExchangeRates;
use Illuminate\Http\Request;

class PlanChoiceController extends Controller
{
    public function __construct(private readonly BillingService $billing)
    {
    }

    public function show(Request $request, ExchangeRates $rates, BachsCatalog $catalog)
    {
        $user = $request->user();

        if ($user->plan_chosen_at) {
            return redirect()->route('app.dashboard');
        }

        $interval = $request->query('interval') === 'year' ? 'year' : 'month';

        return view('app.plans.choose', [
            'user' => $user,
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            'interval' => $interval,
            'catalog' => $catalog,
            'rates' => $rates,
            'cur' => $rates->forUser($user),
            'trialFor' => fn (Plan $p) => $this->billing->trialApplies($user, $p, $interval),
        ]);
    }

    public function free(Request $request)
    {
        $request->user()->forceFill(['plan_chosen_at' => now()])->save();

        return redirect()->route('app.dashboard')
            ->with('status', 'You are on the Free plan. You can upgrade any time.');
    }
}