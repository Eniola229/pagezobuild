<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteDomain extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array', 'verified_at' => 'datetime', 'last_check_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (SiteDomain $d) => app(\App\Services\Domains\DomainManager::class)->release($d));
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
