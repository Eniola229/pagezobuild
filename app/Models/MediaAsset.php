<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MediaAsset extends Model
{
    use HasUuids;

    protected $table = 'media_assets';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }
}
