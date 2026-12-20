<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LegalDocument extends Model
{
    use HasUuids;

    protected $table = 'legal_documents';

    protected $guarded = [];

    protected function casts(): array
    {
        return [];
    }
}
