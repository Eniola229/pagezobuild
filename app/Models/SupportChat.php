<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One conversation between a Pagezo customer and Pagezo support agents. */
class SupportChat extends Model
{
    use HasUuids;

    public const CATEGORIES = [
        'billing' => 'Billing and plans',
        'websites' => 'My website',
        'domains' => 'Domains',
        'editor' => 'Editor and pages',
        'ai' => 'AI builder',
        'account' => 'Account and sign-in',
        'other' => 'Something else',
    ];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public const STATUSES = ['open', 'waiting_user', 'closed'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
            'agent_present_at' => 'datetime',
            'user_polled_at' => 'datetime',
            'last_emailed_at' => 'datetime',
            'user_unread' => 'integer',
            'agent_unread' => 'integer',
            'rating' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id');
    }

    public function presentAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'agent_present_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportChatMessage::class, 'chat_id')->orderBy('created_at')->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SupportChatAttachment::class, 'chat_id');
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    /** Has the customer been away from the chat for a while (no poll in two minutes)? */
    public function userIsAway(): bool
    {
        return $this->user_polled_at === null || $this->user_polled_at->lt(now()->subMinutes(2));
    }
}
