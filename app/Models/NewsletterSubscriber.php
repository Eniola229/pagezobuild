<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsletterSubscriber extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['confirmed' => 'boolean', 'unsubscribed_at' => 'datetime'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function subscribed(): bool
    {
        return $this->confirmed && $this->unsubscribed_at === null;
    }
}
