<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseEnrollment extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['progress' => 'array', 'completed_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(SiteCustomer::class, 'site_customer_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }

    public function percent(): int
    {
        $total = $this->course->lessons()->count();
        if ($total === 0) {
            return 0;
        }

        return (int) round(count((array) ($this->progress ?? [])) / $total * 100);
    }

    /** Has this lesson unlocked yet (drip release)? */
    public function lessonUnlocked(CourseLesson $lesson, int $index): bool
    {
        $drip = (int) ($this->course->drip_days ?? 0);
        if ($drip === 0) {
            return true;
        }

        return $this->created_at->copy()->addDays($drip * $index)->isPast();
    }

    public function markLesson(CourseLesson $lesson): void
    {
        $progress = $this->progress ?? [];
        $progress[$lesson->id] = now()->toIso8601String();
        $this->progress = $progress;

        if ($this->course->lessons()->count() > 0 && count($progress) >= $this->course->lessons()->count()) {
            $this->completed_at = $this->completed_at ?? now();
            if ($this->course->certificate_enabled && ! $this->certificate_number) {
                $this->certificate_number = 'CERT-'.strtoupper(substr($this->id, 0, 8));
            }
        }

        $this->save();
    }
}
