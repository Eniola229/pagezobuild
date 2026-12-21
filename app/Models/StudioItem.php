<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudioItem extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['input_keys' => 'array', 'segments' => 'array'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /** The creation this one was edited from, when it is an edited version. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** Screen recordings are the person's own files: they cannot be edited with AI. */
    public function isEditable(): bool
    {
        return $this->status === 'done' && ! in_array($this->role, ['screen_demo', 'demo_edit'], true) && in_array($this->output_kind, ['image', 'text', 'video'], true)
            && ($this->output_kind === 'text' ? (string) $this->text !== '' : (bool) $this->r2_key);
    }

    public function url(): ?string
    {
        return $this->r2_key ? rtrim((string) config('r2.public_url'), '/').'/'.$this->r2_key : null;
    }
}
