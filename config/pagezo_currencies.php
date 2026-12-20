<?php

/*
|--------------------------------------------------------------------------
| Currencies Pagezo can show prices in
|--------------------------------------------------------------------------
| Hand-coded in .env so you can change them any time (no seeder needed):
|
|   BACHS_CURRENCIES=USD,NGN,GHS,KES,TZS,UGX,RWF,MWK,ZMW,XAF,XOF
|   EXCHANGE_RATE_OVERRIDES=NGN=1550,GHS=15.4      (optional, pins a rate)
|
| The default list is every collection currency Bachs lists in its docs
| (docs.bachs.io, "Sell in local currencies"). Checkout itself is always
| charged in USD, because Bachs subscriptions bill in USD only today.
| After editing .env run:  php artisan config:clear && php artisan rates:fetch
*/

$codes = array_values(array_unique(array_filter(
    array_map(
        fn ($c) => strtoupper(trim($c)),
        explode(',', (string) env('BACHS_CURRENCIES', 'USD,NGN,GHS,KES,TZS,UGX,RWF,MWK,ZMW,XAF,XOF'))
    ),
    fn ($c) => preg_match('/^[A-Z]{3}$/', $c) === 1
)));

if (! in_array('USD', $codes, true)) {
    array_unshift($codes, 'USD');
}

$overrides = [];
foreach (explode(',', (string) env('EXCHANGE_RATE_OVERRIDES', '')) as $pair) {
    $parts = array_map('trim', explode('=', $pair));
    if (count($parts) === 2 && preg_match('/^[A-Za-z]{3}$/', $parts[0]) && is_numeric($parts[1]) && (float) $parts[1] > 0) {
        $overrides[strtoupper($parts[0])] = (float) $parts[1];
    }
}

return [
    'codes' => $codes,

    // Pinned rates (units of that currency per 1 USD). They win over the daily API rate.
    'overrides' => $overrides,

    'names' => [
        'USD' => 'US dollar', 'NGN' => 'Nigerian naira', 'GHS' => 'Ghanaian cedi', 'KES' => 'Kenyan shilling',
        'TZS' => 'Tanzanian shilling', 'UGX' => 'Ugandan shilling', 'RWF' => 'Rwandan franc', 'MWK' => 'Malawian kwacha',
        'ZMW' => 'Zambian kwacha', 'XAF' => 'Central African CFA franc', 'XOF' => 'West African CFA franc',
        'GBP' => 'British pound', 'EUR' => 'Euro', 'CAD' => 'Canadian dollar', 'ZAR' => 'South African rand',
    ],

    'symbols' => [
        'USD' => '$', 'NGN' => '₦', 'GHS' => 'GH₵', 'KES' => 'KSh ', 'TZS' => 'TSh ', 'UGX' => 'USh ', 'RWF' => 'FRw ',
        'MWK' => 'MK ', 'ZMW' => 'ZK ', 'XAF' => 'FCFA ', 'XOF' => 'CFA ', 'GBP' => '£', 'EUR' => '€', 'CAD' => 'CA$', 'ZAR' => 'R ',
    ],

    // Round shown prices to this step (so "₦46,533" shows as "₦46,500"). Anything missing uses 0.01.
    'steps' => [
        'NGN' => 100, 'UGX' => 100, 'TZS' => 100, 'MWK' => 10, 'RWF' => 10, 'XAF' => 10, 'XOF' => 10, 'KES' => 1, 'ZMW' => 0.5,
    ],
];
