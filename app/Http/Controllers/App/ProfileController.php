<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\ExchangeRates;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request, ExchangeRates $rates)
    {
        $user = $request->user();

        return view('app.profile', [
            'user' => $user,
            'timezones' => \DateTimeZone::listIdentifiers(),
            'currencies' => $rates->options(),
            'selectedCurrency' => $rates->forUser($user),
        ]);
    }

    public function update(Request $request, ExchangeRates $rates)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())],
            'display_currency' => ['required', Rule::in($rates->currencies())],
            'theme' => ['required', Rule::in(['light', 'dark', 'system'])],
            'marketing_opt_in' => ['nullable', 'boolean'],
        ]);

        $request->user()->update($data + ['marketing_opt_in' => $request->boolean('marketing_opt_in')]);

        return back()->with('status', 'Your profile is saved.');
    }

    public function password(Request $request)
    {
        $user = $request->user();

        $rules = ['password' => ['required', 'confirmed', Password::defaults()]];

        // People who signed up with Google have no password yet, so there is nothing to confirm.
        if ($user->password) {
            $rules['current_password'] = ['required', 'current_password:web'];
        }

        $request->validate($rules);

        $user->update(['password' => $request->password]);
        AuditLogger::log('user.password_changed', $user);

        return back()->with('status', 'Your password is changed.');
    }
}