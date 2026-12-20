<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A buyable version of a product (size / colour / bundle) with its own SKU, price delta and stock. */
class ProductVariant extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['price_delta_minor' => 'integer', 'stock' => 'integer', 'active' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }

    public function isAvailable(): bool
    {
        return $this->active && ($this->stock === null || $this->stock > 0);
    }
}
