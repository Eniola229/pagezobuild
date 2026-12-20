<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class RefreshCloudflareIps extends Command
{
    protected $signature = 'pagezo:cloudflare-ips';

    protected $description = 'Shows the current Cloudflare ranges so you can compare them with config/pagezo.php';

    public function handle(): int
    {
        $v4 = Http::timeout(10)->get('https://www.cloudflare.com/ips-v4');
        $v6 = Http::timeout(10)->get('https://www.cloudflare.com/ips-v6');

        if ($v4->failed() || $v6->failed()) {
            $this->error('Could not reach Cloudflare. Nothing changed.');

            return self::FAILURE;
        }

        $live = array_filter(array_map('trim', array_merge(explode("\n", $v4->body()), explode("\n", $v6->body()))));
        $current = config('pagezo.cloudflare_ranges');

        $missing = array_values(array_diff($live, $current));

        if ($missing) {
            $this->warn('Cloudflare lists ranges that are not in config/pagezo.php: '.implode(', ', $missing));
            $this->warn('Add them to cloudflare_ranges so visitor IPs stay correct.');
            logger()->warning('Cloudflare IP ranges changed', ['missing' => $missing]);
        } else {
            $this->info('Cloudflare ranges are up to date.');
        }

        return self::SUCCESS;
    }
}
