<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteAiMessage extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array', 'undone_at' => 'datetime'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['queued', 'working'], true);
    }

    /** What the browser needs. The snapshot itself never leaves the server. */
    public function toPayload(): array
    {
        $meta = (array) ($this->meta ?? []);

        return [
            'id' => $this->id,
            'role' => $this->role,
            'kind' => $this->kind,
            'source' => $this->source,
            'status' => $this->status,
            'body' => $this->body,
            'page_id' => $this->page_id,
            'pages' => $meta['pages'] ?? [],
            'suggestions' => $meta['suggestions'] ?? [],
            'phase' => $meta['phase'] ?? null,
            'can_undo' => $this->role === 'ai' && $this->status === 'done' && $this->snapshot !== null && $this->undone_at === null,
            'undone' => $this->undone_at !== null,
            'at' => $this->created_at?->toIso8601String(),
            'age' => $this->created_at ? $this->created_at->diffInSeconds(now()) : 0,
        ];
    }
}
