<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Services\ExchangeRates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Lets a customer pick which currency prices are shown in. Checkout is always charged in USD. */
class BillingCurrencyController extends Controller
{
    public function update(Request $request, ExchangeRates $rates): RedirectResponse
    {
        $data = $request->validate([
            'currency' => ['required', 'string', Rule::in($rates->currencies())],
            'interval' => ['nullable', 'in:month,year'],
        ]);

        $request->user()->forceFill(['display_currency' => $data['currency']])->save();

        return redirect()->route('app.billing', ['interval' => $data['interval'] ?? 'month']);
    }
}
