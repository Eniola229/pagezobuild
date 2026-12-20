<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreOrder extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['items' => 'array', 'paid_at' => 'datetime'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isPaid(): bool
    {
        return in_array($this->status, ['paid', 'fulfilled'], true);
    }

    /** Next per-site order number (PZ-0001 style), safe inside a transaction. */
    public static function nextNumber(Site $site): int
    {
        $max = self::where('site_id', $site->id)->lockForUpdate()->max('number');

        return ((int) $max) + 1;
    }

    public function reference(): string
    {
        return 'PZ-'.$this->number.'-'.substr($this->id, 0, 8);
    }
}
