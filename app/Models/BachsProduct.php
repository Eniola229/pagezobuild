<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A product Pagezo created in its own Bachs account, remembered so it is created only once. */
class BachsProduct extends Model
{
    protected $fillable = ['mode', 'product_key', 'plan_id', 'interval', 'kind', 'amount_cents', 'trial_days', 'bachs_product_id'];
}
