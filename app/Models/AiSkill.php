<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiSkill extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Built-in skills have a key; skills the admin adds do not. */
    public function isBuiltIn(): bool
    {
        return $this->key !== null;
    }
}
