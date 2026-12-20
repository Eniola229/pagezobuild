<?php

namespace App\Console\Commands;

use App\Services\ExchangeRates;
use Illuminate\Console\Command;

class FetchExchangeRates extends Command
{
    protected $signature = 'rates:fetch';

    protected $description = 'Fetches today\'s exchange rates (free API, no key). Old rates are kept if it fails.';

    public function handle(ExchangeRates $rates): int
    {
        try {
            $this->info('Stored '.$rates->fetch().' rates.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            logger()->warning('Exchange rates not updated: '.$e->getMessage());
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
