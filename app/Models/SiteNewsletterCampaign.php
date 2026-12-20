<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One seller newsletter. The platform's own blog newsletter is NewsletterCampaign (a different table). */
class SiteNewsletterCampaign extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(SiteNewsletterDelivery::class, 'campaign_id');
    }

    public function percent(): int
    {
        if ($this->recipients < 1) {
            return 100;
        }

        return (int) min(100, round((($this->sent_count + $this->failed_count) / $this->recipients) * 100));
    }
}
