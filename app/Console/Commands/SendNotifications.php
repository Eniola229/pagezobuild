<?php

namespace App\Console\Commands;

use App\Services\Notifications\NotificationEngine;
use Illuminate\Console\Command;

class SendNotifications extends Command
{
    protected $signature = 'pagezo:notify {--user= : only this user id} {--force : ignore the gap, quiet hours and daily cap (for testing)}';

    protected $description = 'Check every user\'s data and send each one a fresh notification (bell, email, browser). Runs every 30 minutes.';

    public function handle(NotificationEngine $engine): int
    {
        $r = $engine->runAll((bool) $this->option('force'), $this->option('user') ?: null);
        $this->info("Checked {$r['checked']} people, sent {$r['sent']}, skipped {$r['skipped']}.");

        return self::SUCCESS;
    }
}
