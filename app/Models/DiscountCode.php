<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscountCode extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'expires_at' => 'datetime'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function usable(): bool
    {
        return $this->active
            && ($this->expires_at === null || $this->expires_at->isFuture())
            && ($this->max_uses === null || $this->uses < $this->max_uses);
    }

    /** Discount in minor units for a subtotal. */
    public function apply(int $subtotalMinor): int
    {
        if (! $this->usable()) {
            return 0;
        }

        return $this->kind === 'percent'
            ? (int) round($subtotalMinor * min(100, max(0, $this->value)) / 100)
            : (int) min($subtotalMinor, $this->value);
    }
}
