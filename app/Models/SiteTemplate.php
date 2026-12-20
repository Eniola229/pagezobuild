<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SiteTemplate extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['theme' => 'array', 'pages' => 'array', 'is_active' => 'boolean'];
    }

    /** Public URL for the preview media, via r2.public_url + preview_key. */
    public function previewUrl(): ?string
    {
        if (! $this->preview_key) {
            return null;
        }

        return rtrim((string) config('r2.public_url'), '/').'/'.$this->preview_key;
    }

    public function previewKind(): ?string
    {
        if (! $this->preview_mime) {
            return null;
        }

        return str_starts_with($this->preview_mime, 'video/') ? 'video' : 'image';
    }
}