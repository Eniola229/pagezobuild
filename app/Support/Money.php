<?php

namespace App\Support;

use App\Services\ExchangeRates;

class Money
{
    /** "29.00" (a decimal string from Bachs) -> 2900 */
    public static function cents(mixed $value): int
    {
        return $value === null || $value === '' ? 0 : (int) round(((float) $value) * 100);
    }

    /** 2900 -> "$29.00" */
    public static function usd(int $cents): string
    {
        return '$'.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2);
    }

    /** USD cents -> price in the customer's currency, or null when USD or no rate is known. */
    public static function local(int $usdCents, ?string $currency): ?string
    {
        if (! $currency || strtoupper($currency) === 'USD') {
            return null;
        }

        return app(ExchangeRates::class)->format($usdCents, strtoupper($currency));
    }

    public static function dateTime($value): string
    {
        return $value ? $value->format('j M Y') : '-';
    }
}
