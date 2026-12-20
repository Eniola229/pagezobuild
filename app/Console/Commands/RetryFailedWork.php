<?php

namespace App\Console\Commands;

use App\Jobs\ProcessWebhookEvent;
use App\Jobs\SendTrackingEvent;
use App\Models\TrackingEvent;
use App\Models\WebhookEvent;
use Illuminate\Console\Command;

class RetryFailedWork extends Command
{
    protected $signature = 'pagezo:retry-failed';

    protected $description = 'Queues failed webhook events and failed tracking events again (up to 8 attempts each)';

    public function handle(): int
    {
        $w = WebhookEvent::where('status', 'failed')->where('attempts', '<', 8)->limit(100)->get();
        foreach ($w as $event) {
            $event->forceFill(['status' => 'received'])->save();
            ProcessWebhookEvent::dispatch($event->id);
        }

        $t = TrackingEvent::where('status', 'failed')->where('attempts', '<', 8)->limit(100)->get();
        foreach ($t as $row) {
            $row->forceFill(['status' => 'pending'])->save();
            SendTrackingEvent::dispatch($row->id);
        }

        $this->info("Queued {$w->count()} webhook(s) and {$t->count()} tracking event(s).");

        return self::SUCCESS;
    }
}
