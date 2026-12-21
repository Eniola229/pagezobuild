<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseLesson;
use App\Models\SiteCustomer;
use App\Support\SiteResolver;
use App\Support\SiteMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** The student area on the seller site: course list, player, progress, free previews. */
class LearnController extends Controller
{
    public function index(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('courses'), 404);

        $customer = Auth::guard('site')->user();

        if (! $customer) {
            return redirect()->to('/login');
        }

        $enrollments = $customer->enrollments()->with('course')->get();
        $cards = $enrollments->map(function (CourseEnrollment $e) use ($site) {
            $course = $e->course;
            if (! $course) {
                return '';
            }

            return '<div class="pb-card"><h3>'.e($course->title).'</h3><div class="pz-progress"><span style="width:'.$e->percent().'%"></span></div>'
                .'<p class="pz-small">'.$e->percent().'% complete</p><a class="pb-btn" href="/learn/'.$course->slug.'">Continue</a></div>';
        })->implode('');

        $body = '<div class="pz-page"><h1>My courses</h1>'
            .($cards !== '' ? '<div class="pb-cards pb-cards-3">'.$cards.'</div>' : '<p>No courses yet. <a href="/">Browse the shop</a>.</p>')
            .'</div>';

        return response($this->shell($site, 'My courses', $body), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function show(Request $request, string $slug)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('courses'), 404);

        $course = Course::where('site_id', $site->id)->where('slug', $slug)->where('published', true)->firstOrFail();
        $customer = Auth::guard('site')->user();
        $enrollment = $customer ? CourseEnrollment::where('site_customer_id', $customer->id)->where('course_id', $course->id)->first() : null;

        $lessons = $course->lessons;
        $rows = '';
        foreach ($lessons as $i => $lesson) {
            $unlocked = $enrollment && $enrollment->lessonUnlocked($lesson, $i);
            $done = $enrollment && isset(($enrollment->progress ?? [])[$lesson->id]);
            if ($lesson->free_preview || $unlocked) {
                $rows .= '<li><a href="/learn/'.$course->slug.'/'.$lesson->id.'">'.($done ? '<span class="done">Done</span> ' : '').e($lesson->title).'</a><span>'.($lesson->free_preview && ! $enrollment ? 'Free preview' : '').'</span></li>';
            } else {
                $rows .= '<li><span>'.e($lesson->title).'</span><span>'.($enrollment ? 'Unlocks later' : 'Locked').'</span></li>';
            }
        }

        $cta = $enrollment
            ? '<a class="pb-btn" href="/learn/'.$course->slug.'/'.$lessons->first()?->id.'">Continue learning</a>'
            : ($course->isFree()
                ? '<form method="POST" action="/learn/'.$course->slug.'/enroll" style="display:inline"><button class="pb-btn" type="submit">Start free</button></form>'
                : ($course->compare_at_minor > $course->price_minor ? '<p><s>'.SiteMoney::format($course->compare_at_minor, \App\Support\SiteMoney::siteCurrency($site)).'</s> <strong>'.SiteMoney::format($course->price_minor, \App\Support\SiteMoney::siteCurrency($site)).'</strong></p>' : '')
                    .'<button class="pb-btn" data-buy-course="1" data-course-id="'.$course->id.'">Buy course - '.SiteMoney::format($course->price_minor, \App\Support\SiteMoney::siteCurrency($site)).'</button>');

        $sign = $customer ? '<p class="pz-small">Signed in as '.e($customer->email).' - <a href="/logout">Sign out</a></p>'
            : '<p class="pz-small"><a href="/login">Sign in</a> to keep your progress.</p>';

        $body = '<div class="pz-page"><h1>'.e($course->title).'</h1><p>'.e((string) ($course->description ?? '')).'</p>'.$sign
            .$cta.'<ul class="pz-lesson-list">'.$rows.'</ul></div>'
            .($enrollment || $course->isFree() ? '' : $this->buyScript());

        return response($this->shell($site, $course->title, $body, $course->isFree() || $enrollment ? '' : $this->storeJs($site)), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /** Finds the lesson and checks this visitor may open it. Shared by the lesson page and the private stream. */
    private function openLesson(Request $request, string $slug, string $lessonId): array
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('courses'), 404);

        $course = Course::where('site_id', $site->id)->where('slug', $slug)->where('published', true)->firstOrFail();
        $lesson = CourseLesson::where('course_id', $course->id)->where('id', $lessonId)->firstOrFail();
        $customer = Auth::guard('site')->user();
        $enrollment = $customer ? CourseEnrollment::where('site_customer_id', $customer->id)->where('course_id', $course->id)->first() : null;

        $index = $course->lessons->search(fn ($l) => $l->id === $lesson->id);
        $allowed = $lesson->free_preview || ($enrollment && $enrollment->lessonUnlocked($lesson, (int) $index));
        abort_unless($allowed, 403, 'That lesson is locked.');

        return [$site, $course, $lesson, $customer, $enrollment, $index];
    }

    /** The stored file behind a lesson, when it lives in our own storage (an uploaded path, not a web address). */
    private function privateKey(CourseLesson $lesson): ?string
    {
        if ($lesson->media_key) {
            return $lesson->media_key;
        }

        return $lesson->video_url && ! preg_match('#^https?://#i', $lesson->video_url) ? $lesson->video_url : null;
    }

    private function mimeFor(string $key): string
    {
        return match (strtolower(pathinfo($key, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf', 'mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
            'png' => 'image/png', 'jpg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', default => 'application/octet-stream',
        };
    }

    public function lesson(Request $request, string $slug, string $lessonId)
    {
        [$site, $course, $lesson, $customer, $enrollment, $index] = $this->openLesson($request, $slug, $lessonId);

        if ($enrollment && ! isset(($enrollment->progress ?? [])[$lesson->id])) {
            $enrollment->markLesson($lesson);
        }

        $next = $course->lessons->values()->get($index + 1);
        $media = '';
        $watermark = $customer?->email ?: 'preview';
        $streamUrl = '/learn/'.$course->slug.'/'.$lesson->id.'/stream';
        $key = $this->privateKey($lesson);
        $mime = $key ? $this->mimeFor($key) : 'video/mp4';

        if ($lesson->type === 'video' && ($key || $lesson->video_url)) {
            // A private player: our own controls, no download button, and a stored file is streamed so its link stays hidden.
            $media = \App\Services\Sites\CoursePlayer::video($key ? $streamUrl : (string) $lesson->video_url, $watermark, $lesson->id, $mime);
        } elseif ($lesson->type === 'download' && $lesson->media_key) {
            if ($course->allow_download) {
                // Same protected-delivery pipeline as store products.
                $download = \App\Models\ProtectedDownload::issue($site, $lesson->title, $lesson->media_key, $customer, null, null, $lesson->id, 5, 7);
                $media = '<p><a class="pb-btn" href="/d/'.$download->token.'">Download the file</a> <span class="pz-small">(5 downloads, 7 days)</span></p>';
            } elseif ($mime === 'application/pdf') {
                $media = \App\Services\Sites\CoursePlayer::reader($streamUrl, $watermark, $lesson->id, config('pagezo.scheme').'://'.config('pagezo.primary_domain'));
            } elseif (str_starts_with($mime, 'video/')) {
                $media = \App\Services\Sites\CoursePlayer::video($streamUrl, $watermark, $lesson->id, $mime);
            } elseif (str_starts_with($mime, 'image/')) {
                $media = '<img src="'.e($streamUrl).'" alt="" style="max-width:100%;border-radius:var(--pb-radius,14px)" oncontextmenu="return false" draggable="false">';
            } else {
                $media = '<p class="pz-small">This file can only be read by downloading it, and the instructor has turned downloads off for this course. Ask them for a PDF version.</p>';
            }
        }

        $body = '<div class="pz-page"><p class="pz-small"><a href="/learn/'.$course->slug.'">&larr; '.$course->title.'</a></p>'
            .'<h1>'.e($lesson->title).'</h1>'.$media
            .'<div style="max-width:760px;margin-top:16px">'.nl2br(e((string) ($lesson->body ?? ''))).'</div>'
            .($next ? '<p style="margin-top:28px"><a class="pb-btn" href="/learn/'.$course->slug.'/'.$next->id.'">Next: '.e($next->title).'</a></p>' : '<p style="margin-top:28px"><a class="pb-btn" href="/learn/'.$course->slug.'">Back to the course</a></p>')
            .'</div>';

        return response($this->shell($site, $lesson->title, $body), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * The lesson file, passed through this site so the storage address is never shown. Supports Range
     * requests, so video seeks and the PDF opens fast. Same access rules as the lesson page.
     */
    public function stream(Request $request, string $slug, string $lessonId)
    {
        [$site, $course, $lesson] = $this->openLesson($request, $slug, $lessonId);

        $key = $this->privateKey($lesson);
        abort_unless($key && ! str_contains($key, '..') && (str_starts_with($key, 'sites/'.$site->id.'/') || str_starts_with($key, 'sites/'.$site->user_id.'/')), 404);

        // Typing the address into the browser bar would show or save the whole file: only the player and reader may ask for it.
        if (! $course->allow_download && strtolower((string) $request->header('Sec-Fetch-Dest')) === 'document') {
            abort(403, 'Open this lesson from the course page.');
        }

        $r2 = app(\App\Services\R2Storage::class);
        abort_unless($r2->configured(), 503);

        $headers = array_filter(['Range' => $request->header('Range')]);
        $up = \Illuminate\Support\Facades\Http::withHeaders($headers)->withOptions(['stream' => true])->timeout(3600)->get($r2->presignGet($key, 5));
        abort_unless($up->status() === 200 || $up->status() === 206, $up->status() === 416 ? 416 : 404);

        $out = [
            'Content-Type' => $this->mimeFor($key), 'Accept-Ranges' => 'bytes', 'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline', 'X-Content-Type-Options' => 'nosniff', 'X-Robots-Tag' => 'noindex',
        ];
        foreach (['Content-Length', 'Content-Range'] as $h) {
            if ($v = $up->header($h)) {
                $out[$h] = $v;
            }
        }

        return response()->stream(function () use ($up) {
            $body = $up->toPsrResponse()->getBody();
            while (! $body->eof()) {
                echo $body->read(65536);
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
                if (connection_aborted()) {
                    break;
                }
            }
        }, $up->status(), $out);
    }

    public function enrollFree(Request $request, string $slug)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('courses'), 404);

        $course = Course::where('site_id', $site->id)->where('slug', $slug)->where('published', true)->where('price_minor', 0)->firstOrFail();

        $customer = Auth::guard('site')->user();
        if (! $customer) {
            // Free courses still want an account so progress saves; send them to sign-in and back.
            return redirect()->to('/login');
        }

        $enrolled = CourseEnrollment::firstOrCreate(
            ['site_customer_id' => $customer->id, 'course_id' => $course->id],
            ['site_id' => $site->id, 'source' => 'free']
        );

        if ($enrolled->wasRecentlyCreated) {
            \App\Jobs\SendSiteEmail::dispatch($site->id, $customer->email, 'You now have '.$course->title,
                'Your course is ready.', $course->title, $site->publicUrl().'/learn/'.$course->slug, 'Start learning');
        }

        return redirect()->to('/learn/'.$course->slug);
    }

    /** Buy a paid course: same order pipeline, then straight to payment. */
    public function buy(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('courses'), 404);

        $data = $request->validate([
            'course_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190'],
            'code' => ['nullable', 'string', 'max:60'],
        ]);

        $course = Course::where('site_id', $site->id)->where('id', $data['course_id'])->where('published', true)->where('price_minor', '>', 0)->firstOrFail();

        $orders = app(\App\Services\Sites\StoreOrderService::class);
        try {
            $order = $orders->placeCourseOrder($site, $course, $data);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // A code covering the whole price leaves nothing to charge.
        if ($order->total_minor === 0) {
            $orders->markPaid($order, 'discount');

            return response()->json(['number' => $order->reference(), 'redirect' => '/learn/'.$course->slug]);
        }

        $start = app(\App\Services\Sites\CheckoutService::class)->start($site, $order);
        if (($start['ok'] ?? false) && $start['redirect']) {
            return response()->json(['number' => $order->reference(), 'redirect' => $start['redirect']]);
        }

        return response()->json(['message' => $start['reason'] ?? 'Payment could not start. Ask the shop for a payment link.'], 502);
    }

    // ---- helpers -----------------------------------------------------------------

    private function buyScript(): string
    {
        return <<<'JS'
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-buy-course]');
  if (! b) return;
  var name = window.prompt('Your name:');
  if (! name) return;
  var email = window.prompt('Your email (we will create your student account):');
  if (! email) return;
  var code = window.prompt('Discount code (leave empty if you have none):') || '';
  fetch('/_pz/buy-course', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({course_id: b.dataset.courseId, name: name, email: email, code: code.trim()})})
    .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); })
    .then(function (r) { if (! r.ok) { throw new Error(r.j.message || 'Could not start payment'); } window.location.href = r.j.redirect; })
    .catch(function (ex) { window.alert(ex.message); });
});
</script>
JS;
    }

    private function storeJs($site): string
    {
        return \App\Services\Sites\SiteRenderer::storeScript($site);
    }

    private function shell($site, string $title, string $body, string $extraBody = ''): string
    {
        return \App\Services\Sites\SiteRenderer::shell($site, $title, '', $body, '', $extraBody);
    }
}
