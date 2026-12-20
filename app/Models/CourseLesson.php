<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseLesson extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['free_preview' => 'boolean'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function mediaUrl(): ?string
    {
        return $this->media_key ? rtrim((string) config('r2.public_url'), '/').'/'.$this->media_key : null;
    }
}
