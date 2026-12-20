<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime', 'ends_at' => 'datetime', 'plan_ids' => 'array',
            'stackable' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(CouponPrice::class);
    }

    public function redemptionsBy(User $user): int
    {
        return CouponRedemption::where('coupon_id', $this->id)->where('user_id', $user->id)->count();
    }

    public function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = strtoupper(trim($value));
    }

    /** USD cents after the discount, never below one cent. */
    public function discountedCents(int $priceCents): int
    {
        $off = $this->percent_off !== null
            ? (int) round($priceCents * $this->percent_off / 100)
            : (int) $this->amount_off_cents;

        return max(1, $priceCents - $off);
    }

    /** How many paid cycles the discount lasts. null means forever. */
    public function cycles(): ?int
    {
        return match ($this->duration) {
            'once' => 1,
            'repeating' => max(1, (int) $this->duration_cycles),
            default => null,
        };
    }

    public function summary(): string
    {
        $what = $this->percent_off !== null ? $this->percent_off.'% off' : '$'.number_format($this->amount_off_cents / 100, 2).' off';
        $when = match ($this->duration) {
            'once' => 'the first payment',
            'repeating' => 'the first '.$this->duration_cycles.' payments',
            default => 'every payment',
        };

        return "$what $when";
    }
}
