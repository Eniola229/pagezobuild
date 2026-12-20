<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use HasUuids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['limits' => 'array', 'is_active' => 'boolean', 'is_free' => 'boolean'];
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'plan_features')->withPivot(['enabled', 'limit_value']);
    }

    public function limit(string $key): int
    {
        return (int) (($this->limits ?? [])[$key] ?? 0);
    }

    /** USD cents charged each month on the monthly plan. */
    public function monthlyCents(): int
    {
        return (int) $this->monthly_price_cents;
    }

    /** USD cents charged once a year. If the admin did not type one, it is 12 months minus the yearly discount. */
    public function yearlyCents(): int
    {
        if ($this->yearly_price_cents !== null) {
            return (int) $this->yearly_price_cents;
        }

        return (int) round($this->monthlyCents() * 12 * (100 - (int) $this->yearly_discount_percent) / 100);
    }

    public function priceCents(string $interval): int
    {
        return $interval === 'year' ? $this->yearlyCents() : $this->monthlyCents();
    }

    /** What 12 months would cost without the yearly discount (the crossed-out price). */
    public function yearlyFullCents(): int
    {
        return $this->monthlyCents() * 12;
    }

    public function hasYearlyDiscount(): bool
    {
        return ! $this->is_free && $this->yearlyCents() < $this->yearlyFullCents();
    }
    
    public function isSellable(string $interval): bool
    {
        return app(\App\Services\Billing\BachsCatalog::class)->sellable($this, $interval);
    }

    public function productId(string $interval, bool $trial = false): ?string
    {
        return app(\App\Services\Billing\BachsCatalog::class)->find($this, $interval, $trial);
    }

    public static function byProductId(string $productId): ?self
    {
        return self::where(fn ($q) => $q->where('bachs_monthly_product_id', $productId)
            ->orWhere('bachs_monthly_trial_product_id', $productId)
            ->orWhere('bachs_yearly_product_id', $productId)
            ->orWhere('bachs_yearly_trial_product_id', $productId))->first();
    }
}
