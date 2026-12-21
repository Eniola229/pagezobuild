<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseLesson;
use App\Models\Site;
use App\Models\SiteCustomer;
use App\Services\Sites\ImageUploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** The seller's courses: course pages, lessons, students and enrolments. */
class CourseController extends Controller
{
    use OwnsSite;

    public function index(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'courses');

        return view('app.sites.courses.index', [
            'site' => $site,
            'courses' => $site->courses()->withCount(['lessons', 'enrollments'])->get(),
            'discounts' => $site->discountCodes()->get(),
            'students' => SiteCustomer::where('site_id', $site->id)->withCount('enrollments')->latest()->limit(100)->get(),
        ]);
    }

    public function store(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'courses');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:4000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'compare_at' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'drip_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'certificate_enabled' => ['boolean'],
            'allow_download' => ['boolean'],
            'published' => ['boolean'],
            'cover_key' => ['nullable', 'string', 'max:500'],
            'gallery' => ['nullable', 'array', 'max:16'],
            'gallery.*' => ['nullable', 'string', 'max:500'],
            'gallery_sent' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string', 'max:500'],
            'lessons' => ['nullable', 'array', 'max:50'],
            'lessons.*.title' => ['required', 'string', 'max:190'],
            'lessons.*.type' => ['required', 'in:text,video,download'],
            'lessons.*.body' => ['nullable', 'string', 'max:20000'],
            'lessons.*.video_url' => ['nullable', 'string', 'max:500'],
            'lessons.*.media_key' => ['nullable', 'string', 'max:500'],
            'lessons.*.free_preview' => ['boolean'],
        ]);

        // Check every uploaded file before anything is created.
        foreach ($data['lessons'] ?? [] as $lesson) {
            if (! empty($lesson['media_key']) && ! UserAssetController::owns($lesson['media_key'], (string) $request->user()->id)) {
                return back()->withErrors(['lessons' => 'Please choose or upload the lesson file again.'])->withInput();
            }
        }

        $slug = Str::slug($data['title']);
        $base = $slug;
        $i = 2;
        while ($site->courses()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        $newImages = $this->newImages($request, $site, []);
        $media = $this->pickedMedia($request, $data);
        if ($media) {
            $newImages = $media['images'];
        }

        $course = $site->courses()->create([
            'title' => $data['title'], 'slug' => $slug, 'description' => $data['description'] ?? null,
            'price_minor' => (int) round($data['price'] * 100), 'compare_at_minor' => $this->beforePrice($data), 'drip_days' => $data['drip_days'] ?? 0,
            'certificate_enabled' => (bool) ($data['certificate_enabled'] ?? false),
            'allow_download' => (bool) ($data['allow_download'] ?? false),
            'published' => (bool) ($data['published'] ?? false),
            'cover_key' => $media ? ($media['images'][0] ?? null) : (($data['cover_key'] ?? null) ?: ($newImages[0] ?? null)),
            'images' => $newImages,
            'videos' => $media['videos'] ?? null,
            'sort_order' => $site->courses()->count(),
        ]);

        foreach (array_values($data['lessons'] ?? []) as $order => $lesson) {
            $course->lessons()->create([
                'title' => $lesson['title'], 'type' => $lesson['type'],
                'body' => $lesson['body'] ?? null, 'video_url' => $lesson['video_url'] ?? null,
                'media_key' => ($lesson['media_key'] ?? null) ?: null,
                'free_preview' => (bool) ($lesson['free_preview'] ?? false),
                'sort_order' => $order,
            ]);
        }

        return back()->with('status', 'Course created.');
    }

    public function update(Request $request, Site $site, Course $course)
    {
        $this->own($request, $site);
        $this->requires($site, 'courses');
        $this->belongs($site, $course);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:4000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'compare_at' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'drip_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'certificate_enabled' => ['boolean'],
            'allow_download' => ['boolean'],
            'published' => ['boolean'],
            'cover_key' => ['nullable', 'string', 'max:500'],
            'gallery' => ['nullable', 'array', 'max:16'],
            'gallery.*' => ['nullable', 'string', 'max:500'],
            'gallery_sent' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string', 'max:500'],
        ]);

        $keep = array_values(array_diff((array) ($course->images ?? []), (array) ($data['remove_images'] ?? [])));
        $images = $this->newImages($request, $site, $keep);
        $media = $this->pickedMedia($request, $data);
        if ($media) {
            $images = $media['images'];
        }

        $course->forceFill([
            'title' => $data['title'], 'description' => $data['description'] ?? null,
            'price_minor' => (int) round($data['price'] * 100), 'compare_at_minor' => $this->beforePrice($data), 'drip_days' => $data['drip_days'] ?? 0,
            'certificate_enabled' => (bool) ($data['certificate_enabled'] ?? false),
            'allow_download' => (bool) ($data['allow_download'] ?? false),
            'published' => (bool) ($data['published'] ?? false),
            // The edit form has no cover field, so never blank an existing cover.
            'cover_key' => $media ? ($media['images'][0] ?? null) : (in_array($course->cover_key, (array) ($data['remove_images'] ?? []), true) ? ($images[0] ?? null) : (($data['cover_key'] ?? null) ?: ($course->cover_key ?: ($images[0] ?? null)))),
            'images' => $images,
            'videos' => $media ? $media['videos'] : $course->videos,
        ])->save();

        return back()->with('status', 'Course saved.');
    }

    /** The "before" price only counts when it is higher than the price buyers pay now. */
    private function beforePrice(array $data): ?int
    {
        return ($data['compare_at'] ?? null) > $data['price'] ? (int) round($data['compare_at'] * 100) : null;
    }

    /** Pictures and videos chosen in the asset picker: the whole list arrives each time. Null when the form did not use the picker. */
    private function pickedMedia(Request $request, array $data): ?array
    {
        if (! $request->boolean('gallery_sent')) {
            return null;
        }
        $uid = (string) $request->user()->id;
        $picked = collect((array) ($data['gallery'] ?? []))->filter(fn ($k) => is_string($k) && $k !== '' && UserAssetController::owns($k, $uid))->unique()->values();
        $isVideo = fn ($k) => in_array(strtolower(pathinfo($k, PATHINFO_EXTENSION)), ['mp4', 'webm', 'mov', 'm4v'], true);

        return ['images' => $picked->reject($isVideo)->take(8)->values()->all(), 'videos' => $picked->filter($isVideo)->take(4)->values()->all() ?: null];
    }

    /** Existing pictures plus the newly picked ones (up to 8 in total). */
    private function newImages(Request $request, Site $site, array $existing): array
    {
        $files = (array) $request->file('images');
        if ($files === []) {
            return array_values($existing);
        }

        $uploads = app(ImageUploads::class);
        abort_unless($uploads->configured(), 503, 'File storage is not set up yet, so pictures cannot be uploaded.');
        $added = $uploads->store('sites/'.$site->id.'/media', $files, max(0, 8 - count($existing)));

        return array_slice(array_values(array_merge($existing, $added)), 0, 8);
    }

    public function destroy(Request $request, Site $site, Course $course)
    {
        $this->own($request, $site);
        $this->requires($site, 'courses');
        $this->belongs($site, $course);

        $course->lessons()->delete();
        $course->enrollments()->delete();
        $course->delete();

        return back()->with('status', 'Course deleted.');
    }

    public function storeLesson(Request $request, Site $site, Course $course)
    {
        $this->own($request, $site);
        $this->requires($site, 'courses');
        $this->belongs($site, $course);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'type' => ['required', 'in:text,video,download'],
            'body' => ['nullable', 'string', 'max:20000'],
            'video_url' => ['nullable', 'string', 'max:500'],
            'media_key' => ['nullable', 'string', 'max:500'],
            'free_preview' => ['boolean'],
        ]);

        $mediaKey = trim((string) ($data['media_key'] ?? ''));
        if ($mediaKey !== '' && ! UserAssetController::owns($mediaKey, (string) $request->user()->id)) {
            return back()->withErrors(['media_key' => 'Please choose or upload the file again.'])->withInput();
        }
        $data['media_key'] = $mediaKey !== '' ? $mediaKey : null;

        $course->lessons()->create([
            'title' => $data['title'], 'type' => $data['type'],
            'body' => $data['body'] ?? null, 'video_url' => $data['video_url'] ?? null,
            'media_key' => $data['media_key'] ?? null, 'free_preview' => (bool) ($data['free_preview'] ?? false),
            'sort_order' => $course->lessons()->count(),
        ]);

        return back()->with('status', 'Lesson added.');
    }

    public function destroyLesson(Request $request, Site $site, Course $course, CourseLesson $lesson)
    {
        $this->own($request, $site);
        $this->requires($site, 'courses');
        $this->belongs($site, $course);
        abort_unless($lesson->course_id === $course->id, 404);

        $lesson->delete();

        return back()->with('status', 'Lesson removed.');
    }

    /** Give a student a course for free (the "comp" button). */
    public function enroll(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'courses');

        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'name' => ['required', 'string', 'max:190'],
            'course_id' => ['required', 'string'],
        ]);

        $course = $site->courses()->where('id', $data['course_id'])->firstOrFail();

        $customer = SiteCustomer::firstOrCreate(
            ['site_id' => $site->id, 'email' => strtolower($data['email'])],
            ['name' => $data['name'], 'password' => Str::random(12)]
        );

        $enrolled = CourseEnrollment::firstOrCreate(
            ['site_customer_id' => $customer->id, 'course_id' => $course->id],
            ['site_id' => $site->id, 'source' => 'admin']
        );

        if ($enrolled->wasRecentlyCreated) {
            \App\Jobs\SendSiteEmail::dispatch($site->id, $customer->email, 'You now have '.$course->title,
                'Your course is ready.', $course->title, $site->publicUrl().'/learn/'.$course->slug, 'Start learning');
        }

        return back()->with('status', $customer->email.' now has '.$course->title.'. They sign in on your site with their email.');
    }
}
