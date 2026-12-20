<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SitePage extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'locked_blocks' => 'array'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return array<int, array> the section list, always an array */
    public function sections(): array
    {
        $blocks = $this->blocks ?? [];

        return array_values(array_filter($blocks, fn ($b) => is_array($b) && isset($b['type'])));
    }

    public function lockedIds(): array
    {
        return array_values(array_filter((array) ($this->locked_blocks ?? []), 'is_string'));
    }
}
