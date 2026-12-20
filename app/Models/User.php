<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasUuids, Notifiable, SoftDeletes;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'terms_accepted_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_login_at' => 'datetime',
            'marketing_opt_in' => 'boolean',
            'trial_used_at' => 'datetime',
            'sites_offline_at' => 'datetime',
            'notify_email' => 'boolean',
            'notify_browser' => 'boolean',
            'notify_last_at' => 'datetime',
            'notify_last_email_at' => 'datetime',
            'tracking_consent' => 'boolean',
            'tracking_ids' => 'array',
        ];
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\QueuedVerifyEmail());
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\QueuedResetPassword($token));
    }

    public function subscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    /** Everyone who may receive the newsletter: opted in, verified, not suspended or deleted. */
    public function scopeNewsletterRecipients(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('marketing_opt_in', true)
            ->whereNotNull('email_verified_at')
            ->whereNull('suspended_at')
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'suspended'));
    }
}
