<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiRoleAssignment extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'role';

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [];
    }
}
