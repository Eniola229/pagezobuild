<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Feature extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['resume_at' => 'datetime'];
    }
}
