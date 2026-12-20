<?php

namespace App\Support;

use App\Models\Site;

/** Money for seller stores: minor units (kobo/cents/pesewas) in the site's currency. */
class SiteMoney
{
    public const CURRENCIES = ['NGN', 'USD', 'GHS', 'KES', 'ZAR', 'GBP', 'EUR', 'CAD'];

    public static function siteCurrency(Site $site): string
    {
        $c = strtoupper((string) $site->setting('currency', 'NGN'));

        return in_array($c, self::CURRENCIES, true) ? $c : 'NGN';
    }

    public static function format(int $minor, string $currency = 'NGN'): string
    {
        $symbol = \App\Models\Setting::get('currency_symbol_'.$currency, config('billing.currency_symbols.'.$currency, '')) ?: config('billing.currency_symbols.'.$currency, '');

        return $symbol.number_format($minor / 100, 2);
    }

    /** Providers (Paystack, Flutterwave) want the same minor units we store. */
    public static function toProviderAmount(int $minor): int
    {
        return $minor;
    }

    public static function symbol(string $currency): string
    {
        return config('billing.currency_symbols.'.$currency, '');
    }
}
