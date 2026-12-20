<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'certificate_enabled' => 'boolean', 'allow_download' => 'boolean', 'images' => 'array', 'videos' => 'array'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class, 'course_id')->orderBy('sort_order');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class, 'course_id');
    }

    public function coverUrl(): ?string
    {
        return $this->cover_key ? rtrim((string) config('r2.public_url'), '/').'/'.$this->cover_key : null;
    }

    /** Every picture of the course (cover first), as public URLs. */
    public function imageUrls(): array
    {
        $base = rtrim((string) config('r2.public_url'), '/').'/';

        return collect(array_merge($this->cover_key ? [$this->cover_key] : [], (array) ($this->images ?? [])))
            ->unique()->map(fn ($k) => $base.$k)->values()->all();
    }

    public function isFree(): bool
    {
        return $this->price_minor === 0;
    }
}
