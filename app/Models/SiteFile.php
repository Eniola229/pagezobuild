<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** A private document the seller uploaded (PDF, zip, ebook...) for a digital product or lesson. */
class SiteFile extends Model
{
    use HasUuids;

    protected $guarded = [];
}
