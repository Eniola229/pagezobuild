<?php

namespace App\Jobs;

use App\Models\TrackingEvent;
use App\Services\Tracking\TrackingManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendTrackingEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(public string $eventRowId)
    {
    }

    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(TrackingManager $manager): void
    {
        $row = TrackingEvent::find($this->eventRowId);
        if (! $row || $row->status === 'sent') {
            return;
        }

        $row->increment('attempts');

        try {
            $manager->driver($row->platform)->send($row);
            $row->forceFill(['status' => 'sent', 'sent_at' => now(), 'error' => null])->save();
        } catch (\Throwable $e) {
            $row->forceFill(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000)])->save();
            throw $e;
        }
    }
}
