<?php

namespace App\Services\Tracking;

use App\Models\TrackingEvent;

interface TrackingDriver
{
    public function key(): string;

    public function configured(): bool;

    /** Send one event. Throw on any failure so it is retried. */
    public function send(TrackingEvent $event): void;
}
