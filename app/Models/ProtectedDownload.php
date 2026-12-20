<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProtectedDownload extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(SiteCustomer::class, 'site_customer_id');
    }

    public function usable(): bool
    {
        return $this->downloads < $this->max_downloads && $this->expires_at->isFuture();
    }

    public static function issue(Site $site, string $label, string $mediaKey, ?SiteCustomer $customer, ?string $orderId = null, ?string $productId = null, ?string $lessonId = null, int $max = 3, int $days = 30): self
    {
        return self::create([
            'site_id' => $site->id, 'site_customer_id' => $customer?->id, 'order_id' => $orderId,
            'product_id' => $productId, 'lesson_id' => $lessonId, 'label' => $label, 'media_key' => $mediaKey,
            'token' => bin2hex(random_bytes(24)), 'max_downloads' => $max,
            'expires_at' => now()->addDays($days),
        ]);
    }
}
