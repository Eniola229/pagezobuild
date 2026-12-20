<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportChatMessage extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime', 'read_at' => 'datetime'];
    }

    public function chat(): BelongsTo
    {
        return $this->belongsTo(SupportChat::class, 'chat_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SupportChatAttachment::class, 'message_id');
    }

    public function isNote(): bool
    {
        return $this->kind === 'note';
    }

    public function isEvent(): bool
    {
        return $this->kind === 'event' || $this->sender_type === 'system';
    }

    public function senderName(): string
    {
        return match ($this->sender_type) {
            'user' => $this->user?->name ?? 'Customer',
            'admin' => $this->admin?->name ?? 'Support agent',
            default => 'System',
        };
    }
}
