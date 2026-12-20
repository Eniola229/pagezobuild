<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    use HasUuids;

    protected $table = 'webhook_events';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['payload' => 'array', 'event_created_at' => 'datetime', 'received_at' => 'datetime', 'processed_at' => 'datetime'];
    }
}
