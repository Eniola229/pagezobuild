<?php

namespace App\Console\Commands;

use App\Services\Billing\BachsCatalog;
use Illuminate\Console\Command;

class SyncBachsProducts extends Command
{
    protected $signature = 'bachs:sync-products';

    protected $description = 'Creates the plan products in your Bachs account from the plans in the admin panel. Safe to run again.';

    public function handle(BachsCatalog $catalog): int
    {
        if (! $catalog->configured()) {
            $this->error('BACHS_SECRET_KEY is not set in .env.');

            return self::FAILURE;
        }

        $report = $catalog->syncAll();

        if (! $report) {
            $this->warn('No paid plans with a price were found. Add them in the admin panel first.');

            return self::SUCCESS;
        }

        $this->table(['Plan', 'Period', 'Kind', 'Bachs product', 'Problem'], array_map(
            fn ($r) => [$r['plan'], $r['interval'], $r['kind'], $r['product'] ?? '-', $r['error'] ?? ''],
            $report
        ));

        return collect($report)->contains(fn ($r) => $r['error']) ? self::FAILURE : self::SUCCESS;
    }
}
