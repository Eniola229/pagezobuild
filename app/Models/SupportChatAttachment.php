<?php

namespace App\Models;

use App\Services\R2Storage;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportChatAttachment extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function chat(): BelongsTo
    {
        return $this->belongsTo(SupportChat::class, 'chat_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(SupportChatMessage::class, 'message_id');
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function isVideo(): bool
    {
        return str_starts_with((string) $this->mime, 'video/');
    }

    /** Short-lived private link. Null when storage is not connected. */
    public function url(int $minutes = 30): ?string
    {
        $r2 = app(R2Storage::class);

        return $r2->configured() ? $r2->presignGet($this->r2_key, $minutes) : null;
    }

    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_name,
            'mime' => $this->mime,
            'size' => $this->size,
            'is_image' => $this->isImage(),
            'is_video' => $this->isVideo(),
            'url' => $this->url(),
        ];
    }
}
