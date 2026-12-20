<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** One message in the bell. The same message is also emailed and pushed to the browser. */
class AppNotification extends Model
{
    use HasUuids;

    protected $table = 'app_notifications';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'emailed_at' => 'datetime', 'pushed_at' => 'datetime'];
    }

    /** Link that marks it read and sends the person on, so every click is counted. */
    public function goUrl(): string
    {
        return route('app.notifications.go', $this->id);
    }
}
