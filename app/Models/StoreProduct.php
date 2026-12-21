<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreProduct extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['images' => 'array', 'videos' => 'array', 'options' => 'array', 'active' => 'boolean', 'is_digital' => 'boolean'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StoreCategory::class, 'category_id');
    }

    public function variants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\ProductVariant::class, 'product_id')->orderBy('sort_order');
    }
    public function downloads(): HasMany
    {
        return $this->hasMany(ProtectedDownload::class, 'product_id');
    }

    public function imageUrl(): ?string
    {
        return $this->image_key ? rtrim((string) config('r2.public_url'), '/').'/'.$this->image_key : null;
    }

    public function isAvailable(): bool
    {
        return $this->active && ($this->stock === null || $this->stock > 0);
    }
}
