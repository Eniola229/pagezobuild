<?php

namespace App\Services;

use App\Models\ExchangeRate;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Daily exchange rates from the free Exchange Rate API open endpoint (no key).
 * Used only to SHOW prices in the customer's currency. Checkout is always charged in USD.
 *
 * Which currencies are offered comes from BACHS_CURRENCIES in .env (config/pagezo_currencies.php).
 * Rates refresh themselves when they are missing or stale, so no seeder is needed.
 */
class ExchangeRates
{
    private ?array $memo = null;

    /** Currency codes we offer, USD first. Edit BACHS_CURRENCIES in .env to change them. @return string[] */
    public function currencies(): array
    {
        return config('pagezo_currencies.codes');
    }

    public function isSupported(?string $currency): bool
    {
        return $currency !== null && in_array(strtoupper($currency), $this->currencies(), true);
    }

    /** The currency to show this customer: their saved choice if we still offer it, else USD. */
    public function forUser(?User $user): string
    {
        $c = strtoupper((string) ($user?->display_currency ?? ''));

        return $this->isSupported($c) ? $c : 'USD';
    }

    /** Currencies for the picker: code, name, symbol, and whether we have a rate right now. @return array<string,array{name:string,symbol:string,available:bool}> */
    public function options(): array
    {
        $out = [];
        foreach ($this->currencies() as $code) {
            $out[$code] = [
                'name' => config('pagezo_currencies.names.'.$code, $code),
                'symbol' => trim((string) config('pagezo_currencies.symbols.'.$code, $code)),
                'available' => $this->rate($code) !== null,
            ];
        }

        return $out;
    }

    /** @return array<string,float> */
    private function stored(): array
    {
        return Cache::remember('exchange.rates.v2', 3600, fn () => ExchangeRate::query()
            ->whereIn('currency', $this->currencies())
            ->pluck('rate', 'currency')
            ->map(fn ($r) => (float) $r)
            ->all());
    }

    /** Stored rates, topped up from the API when something is missing or old. Never breaks the page. @return array<string,float> */
    private function rates(): array
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        $overrides = config('pagezo_currencies.overrides', []);
        $rates = $this->stored();

        $missing = array_diff($this->currencies(), ['USD'], array_keys($rates), array_keys($overrides));

        if (($missing || $this->isStale()) && Cache::add('exchange.rates.lazy-refresh', 1, 900)) {
            try {
                $this->fetch(5);
                $rates = $this->stored();
            } catch (\Throwable $e) {
                logger()->warning('Exchange rates could not refresh on demand: '.$e->getMessage());
            }
        }

        $rates = array_merge($rates, $overrides);
        $rates['USD'] = 1.0;

        return $this->memo = $rates;
    }

    public function rate(string $currency): ?float
    {
        return $this->rates()[strtoupper($currency)] ?? null;
    }

    public function lastUpdated(): ?Carbon
    {
        $v = Setting::get('rates.fetched_at');

        return $v ? Carbon::parse($v) : null;
    }

    public function isStale(): bool
    {
        $at = $this->lastUpdated();

        return ! $at || $at->lt(now()->subDays((int) config('billing.exchange_rates.stale_after_days', 2)));
    }

    /** "₦46,500" for USD cents, or null when we have no rate (or it is USD). */
    public function format(int $usdCents, string $currency): ?string
    {
        $currency = strtoupper($currency);
        $rate = $this->rate($currency);
        if (! $rate) {
            return null;
        }

        $step = (float) config('pagezo_currencies.steps.'.$currency, 0.01);
        $amount = $usdCents / 100 * $rate;
        $amount = round($amount / $step) * $step;
        $decimals = $step < 1 ? 2 : 0;
        $symbol = config('pagezo_currencies.symbols.'.$currency, config('billing.currency_symbols.'.$currency, $currency.' '));

        return $symbol.number_format($amount, $amount == floor($amount) ? 0 : $decimals);
    }

    /**
     * Fetches today's rates for the currencies in BACHS_CURRENCIES only.
     * Returns how many were stored. Keeps old rates if anything goes wrong.
     */
    public function fetch(int $timeout = 15): int
    {
        $response = Http::timeout($timeout)->acceptJson()->get(config('billing.exchange_rates.url'));
        $json = $response->json();

        if ($response->failed() || ($json['result'] ?? null) !== 'success' || ! is_array($json['rates'] ?? null)) {
            throw new \RuntimeException('Exchange rate service did not return rates (HTTP '.$response->status().').');
        }

        $now = now();
        $count = 0;
        $missing = [];

        foreach (array_diff($this->currencies(), ['USD']) as $code) {
            $rate = $json['rates'][$code] ?? null;
            if (! is_numeric($rate) || $rate <= 0) {
                $missing[] = $code;

                continue;
            }
            ExchangeRate::updateOrCreate(['currency' => $code], ['rate' => (string) $rate, 'fetched_at' => $now]);
            $count++;
        }

        if ($count === 0) {
            throw new \RuntimeException('Exchange rate service returned none of the currencies in BACHS_CURRENCIES.');
        }

        if ($missing) {
            logger()->warning('Exchange rate service has no rate for: '.implode(', ', $missing));
        }

        // Drop rows for currencies we no longer offer (older versions stored every currency).
        ExchangeRate::query()->whereNotIn('currency', $this->currencies())->delete();

        Setting::set('rates.fetched_at', $now->toIso8601String());
        Cache::forget('exchange.rates');
        Cache::forget('exchange.rates.v2');
        $this->memo = null;

        return $count;
    }
}
