<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime', 'current_period_start' => 'datetime', 'current_period_end' => 'datetime',
            'next_billed_at' => 'datetime', 'canceled_at' => 'datetime', 'ended_at' => 'datetime', 'past_due_since' => 'datetime',
            'admin_ends_at' => 'datetime', 'last_event_at' => 'datetime', 'cancel_at_period_end' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(SubscriptionEvent::class)->latest('created_at');
    }

    /** Does this subscription give its plan to the customer right now? */
    public function grantsAccess(): bool
    {
        if ($this->source === 'admin') {
            return $this->status === 'active' && ($this->admin_ends_at === null || $this->admin_ends_at->isFuture());
        }

        return match ($this->status) {
            'trialing', 'active' => true,
            'past_due' => $this->withinGrace(),
            default => false,
        };
    }

    public function withinGrace(): bool
    {
        $since = $this->past_due_since ?? now();

        return $since->copy()->addDays(config('billing.past_due_grace_days'))->isFuture();
    }

    /** Label for the customer: what is true right now. */
    public function label(): string
    {
        if ($this->status === 'active' && $this->cancel_at_period_end) {
            return 'Cancels at the end of the period';
        }

        return match ($this->status) {
            'pending' => 'Waiting for payment',
            'trialing' => 'Free trial',
            'active' => 'Active',
            'past_due' => 'Payment failed',
            'unpaid' => 'Unpaid',
            'paused' => 'Paused',
            'canceled' => 'Cancelled',
            'expired' => 'Expired',
            default => ucfirst($this->status),
        };
    }

    public function isLive(): bool
    {
        return in_array($this->status, ['trialing', 'active', 'past_due', 'unpaid', 'paused'], true);
    }
}
