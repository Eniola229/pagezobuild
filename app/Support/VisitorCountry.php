<?php

namespace App\Support;

use Illuminate\Http\Request;

class VisitorCountry
{
    /** Two-letter country from Cloudflare's CF-IPCountry header, or null when unknown. */
    public static function fromRequest(Request $request): ?string
    {
        $code = strtoupper((string) $request->header('CF-IPCountry'));

        return preg_match('/^[A-Z]{2}$/', $code) && ! in_array($code, ['XX', 'T1'], true) ? $code : null;
    }

    public static function currency(?string $country): string
    {
        return config('pagezo.country_currency.'.$country, 'USD');
    }
}
