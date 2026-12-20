<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CouponPrice extends Model
{
    use HasUuids;

    protected $table = 'coupon_prices';

    protected $guarded = [];

    protected function casts(): array
    {
        return [];
    }
}
