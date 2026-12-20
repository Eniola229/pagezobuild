<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Site;
use App\Models\StudioItem;
use App\Models\StoreProduct;
use App\Services\Ai\CreditsUnavailable;
use App\Services\Ai\StudioService;
use App\Services\Sites\ImageUploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** The AI marketing studio: flyers, ads videos, ad/social copy for products and courses. */
class StudioController extends Controller
{
    use OwnsSite;

    /** Marketing Studio. A website is optional: connect one only when you want its real products and prices used. */
    public function hub(Request $request)
    {
        $sites = Site::where('user_id', $request->user()->id)->orderBy('name')->get()->filter(fn ($s) => $s->admin_status !== 'suspended')->values();
        $site = $request->query('site') ? $sites->firstWhere('id', $request->query('site')) : null;

        return $this->render($request, $site, $sites);
    }

    /** Old per-site address: send people to the hub with that site selected. */
    public function index(Request $request, Site $site)
    {
        $this->own($request, $site);

        return redirect()->route('app.studio', ['site' => $site->id]);
    }

    private function render(Request $request, ?Site $site, $sites)
    {
        $user = $request->user();
        $products = $site ? $site->storeProducts()->where('active', true)->orderBy('name')->get() : collect();
        $courses = $site ? $site->courses()->orderBy('title')->get() : collect();

        return view('app.sites.studio.index', [
            'site' => $site,
            'sites' => $sites,
            'items' => StudioItem::where('user_id', $user->id)->with('product', 'course', 'site')->latest()->limit(60)->get(),
            'products' => $products->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name,
                'images' => collect(array_merge($p->image_key ? [$p->image_key] : [], (array) ($p->images ?? [])))->unique()->map(fn ($k) => ['key' => $k, 'url' => ImageUploads::publicUrl($k)])->values()->all(),
            ])->values(),
            'courses' => $courses->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->title,
                'images' => collect(array_merge($c->cover_key ? [$c->cover_key] : [], (array) ($c->images ?? [])))->unique()->map(fn ($k) => ['key' => $k, 'url' => ImageUploads::publicUrl($k)])->values()->all(),
            ])->values(),
            'assets' => \App\Models\SiteMedia::where('user_id', $user->id)->where('kind', 'image')->latest()->limit(60)->get()
                ->map(fn ($m) => ['key' => $m->r2_key, 'url' => $m->url()])->values(),
            'credits' => \App\Services\Ai\CreditLedger::summary($user),
            'uploadsOn' => app(ImageUploads::class)->configured(),
            'rolesReady' => [
                'flyer' => $this->ready('flyer_generator'),
                'copy' => $this->ready('marketing_copy'),
                'video' => $this->ready('video_promo'),
                'image' => $this->ready('image_editor') || $this->ready('flyer_generator'),
            ],
            'features' => [
                'flyer' => \App\Support\Feature::enabled('ai_flyer_generator', $user),
                'copy' => \App\Support\Feature::enabled('ai_copywriter', $user),
                'video' => \App\Support\Feature::enabled('ai_video_creator', $user),
            ],
        ]);
    }

    /** Old per-site endpoint, kept so nothing breaks: same as create() with the site chosen. */
    public function generate(Request $request, Site $site, string $kind)
    {
        $this->own($request, $site);
        $request->merge(['site_id' => $site->id]);

        return $this->create($request, $kind);
    }

    /** Make something. Needs no site: a description (and optional pictures) is enough. */
    public function create(Request $request, string $kind)
    {
        $user = $request->user();
        abort_unless(in_array($kind, ['flyer', 'copy', 'video', 'remove_bg', 'enhance'], true), 404);

        $data = $request->validate([
            'site_id' => ['nullable', 'string'],
            'product_id' => ['nullable', 'string'],
            'course_id' => ['nullable', 'string'],
            'brief' => ['nullable', 'string', 'max:1500'],
            'channel' => ['nullable', 'in:instagram,tiktok,whatsapp,facebook'],
            'flyer_kind' => ['nullable', 'in:square,status'],
            'size' => ['nullable', 'string', 'max:30', 'regex:/^(square|landscape|portrait|\d{3,4}x\d{3,4})$/'],
            'purpose' => ['nullable', 'string', 'max:300'],
            'input_keys' => ['nullable', 'array', 'max:6'],
            'input_keys.*' => ['string', 'max:500'],
        ]);

        $feature = ['flyer' => 'ai_flyer_generator', 'remove_bg' => 'ai_flyer_generator', 'enhance' => 'ai_flyer_generator', 'copy' => 'ai_copywriter', 'video' => 'ai_video_creator'][$kind];
        abort_unless(\App\Support\Feature::enabled($feature, $user), 403, 'That studio tool is not on your plan.');

        // The website is optional; when given it must be yours, and so must its product or course.
        $site = ($data['site_id'] ?? '') !== '' ? Site::where('user_id', $user->id)->find($data['site_id']) : null;
        abort_if(($data['site_id'] ?? '') !== '' && ! $site, 404);
        $product = $site && ($data['product_id'] ?? '') !== '' ? StoreProduct::where('site_id', $site->id)->find($data['product_id']) : null;
        $course = $site && ($data['course_id'] ?? '') !== '' ? Course::where('site_id', $site->id)->find($data['course_id']) : null;

        $keys = $this->allowedKeys($user->id, (array) ($data['input_keys'] ?? []));
        $brief = trim((string) ($data['brief'] ?? ''));

        if (in_array($kind, ['remove_bg', 'enhance'], true) && $keys === []) {
            return response()->json(['message' => 'Choose or upload at least one picture first.'], 422);
        }
        if (in_array($kind, ['flyer', 'copy', 'video'], true) && $brief === '' && ! $product && ! $course && $keys === []) {
            return response()->json(['message' => 'Tell the studio what it is about first (a few words is enough).'], 422);
        }

        $studio = app(StudioService::class);
        $made = [];

        try {
            if (in_array($kind, ['remove_bg', 'enhance'], true)) {
                // One result per picture, so each can be downloaded on its own.
                foreach (array_slice($keys, 0, 4) as $key) {
                    $made[] = $studio->make($user, $site, $kind, ['input_keys' => [$key]]);
                }
            } else {
                $made[] = $studio->make($user, $site, $kind, [
                    'brief' => $brief, 'product' => $product, 'course' => $course, 'channel' => $data['channel'] ?? 'instagram',
                    'flyer_kind' => $data['flyer_kind'] ?? 'square', 'size' => $data['size'] ?? null, 'purpose' => $data['purpose'] ?? '', 'input_keys' => $keys,
                ]);
            }
        } catch (CreditsUnavailable $e) {
            return response()->json(['message' => $e->getMessage(), 'items' => array_map(fn ($i) => $this->itemArray($i), $made)], 402);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => $this->friendly($e), 'items' => array_map(fn ($i) => $this->itemArray($i), $made)], 502);
        }

        return response()->json([
            'ok' => true, 'items' => array_map(fn ($i) => $this->itemArray($i), $made),
            'note' => $kind === 'video' ? 'Your ads video is being made. It takes a few minutes and shows up in "Your creations" when it is ready.' : null,
        ]);
    }

    /** Upload pictures to use in the studio (no website needed). */
    public function upload(Request $request, ImageUploads $uploads)
    {
        abort_unless($uploads->configured(), 503, 'File storage is not set up yet.');
        $request->validate(['files' => ['required', 'array', 'max:6'], 'files.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:8192']]);

        $keys = $uploads->store('users/'.$request->user()->id.'/studio-inputs', (array) $request->file('files'), 6);
        if ($keys === []) {
            return response()->json(['message' => 'Those files could not be used. Use JPG, PNG or WebP pictures under 8 MB.'], 422);
        }

        return response()->json(['files' => array_map(fn ($k) => ['key' => $k, 'url' => ImageUploads::publicUrl($k)], $keys)]);
    }

    public function destroyItem(Request $request, StudioItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        $this->removeItem($item);

        return back()->with('status', 'Output deleted.');
    }

    /** Screen demo recorder page. Works without a website; the recording happens in the browser and only the finished file is uploaded. */
    public function recorder(Request $request)
    {
        $sites = Site::where('user_id', $request->user()->id)->orderBy('name')->get()->filter(fn ($s) => $s->admin_status !== 'suspended')->values();
        $site = $request->query('site') ? $sites->firstWhere('id', $request->query('site')) : null;

        return view('app.sites.studio.recorder', ['site' => $site, 'sites' => $sites, 'r2' => app(\App\Services\R2Storage::class)->configured()]);
    }

    /** Site-less upload of a finished recording (stored under the person, not a website). */
    public function userRecordingPresign(Request $request)
    {
        $r2 = app(\App\Services\R2Storage::class);
        abort_unless($r2->configured(), 503, 'File storage is not set up yet.');
        $data = $request->validate(['mime' => ['required', 'in:video/webm,video/mp4']]);
        $key = 'users/'.$request->user()->id.'/studio/rec-'.\Illuminate\Support\Str::uuid().($data['mime'] === 'video/mp4' ? '.mp4' : '.webm');

        return response()->json(['key' => $key, 'upload_url' => $r2->presignPut($key, $data['mime'])]);
    }

    public function userRecordingComplete(Request $request)
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:500'], 'title' => ['nullable', 'string', 'max:120'], 'site_id' => ['nullable', 'string']]);
        abort_unless(str_starts_with($data['key'], 'users/'.$request->user()->id.'/studio/rec-') && ! str_contains($data['key'], '..'), 422, 'Unknown file.');
        $head = app(\App\Services\R2Storage::class)->head($data['key']);
        abort_unless($head, 422, 'The upload did not arrive. Please try again.');
        abort_if($head['size'] > 800 * 1024 * 1024, 422, 'That recording is too large.');
        $site = ($data['site_id'] ?? '') !== '' ? Site::where('user_id', $request->user()->id)->find($data['site_id']) : null;

        $item = StudioItem::create([
            'site_id' => $site?->id, 'user_id' => $request->user()->id, 'role' => 'screen_demo',
            'prompt' => $data['title'] ?? null, 'output_kind' => 'video', 'status' => 'done', 'r2_key' => $data['key'],
        ]);

        return response()->json(['ok' => true, 'item' => $this->itemArray($item)]);
    }

    public function recordingPresign(Request $request, Site $site)
    {
        $this->own($request, $site);
        return $this->userRecordingPresign($request);
    }

    public function recordingComplete(Request $request, Site $site)
    {
        $this->own($request, $site);
        $request->merge(['site_id' => $site->id]);

        return $this->userRecordingComplete($request);
    }

    public function destroy(Request $request, Site $site, StudioItem $item)
    {
        $this->own($request, $site);
        $this->belongs($site, $item);
        $this->removeItem($item);

        return back()->with('status', 'Output deleted.');
    }

    private function removeItem(StudioItem $item): void
    {
        if ($item->r2_key) {
            try {
                app(\App\Services\R2Storage::class)->delete($item->r2_key);
            } catch (\Throwable) {
            }
        }
        $item->delete();
    }

    /** Only pictures that belong to this person: their uploads, their asset library and their own sites. */
    private function allowedKeys(string $userId, array $keys): array
    {
        $prefixes = ['users/'.$userId.'/', 'sites/'.$userId.'/'];
        foreach (Site::where('user_id', $userId)->pluck('id') as $sid) {
            $prefixes[] = 'sites/'.$sid.'/';
        }

        return array_values(array_unique(array_filter($keys, function ($k) use ($prefixes) {
            if (! is_string($k) || str_contains($k, '..')) {
                return false;
            }
            foreach ($prefixes as $p) {
                if (str_starts_with($k, $p)) {
                    return true;
                }
            }

            return false;
        })));
    }

    private function friendly(\Throwable $e): string
    {
        $m = $e->getMessage();
        if ($e instanceof \App\Services\Ai\Missing || $e instanceof \App\Services\Ai\Failure || str_contains($m, 'could not be read') || str_contains($m, 'cannot edit pictures')) {
            return $m;
        }

        return 'The studio could not finish that just now. Please try again in a moment.';
    }

    /** Student certificate download (seller side). */
    public function certificate(Request $request, Site $site, CourseEnrollment $enrollment)
    {
        $this->own($request, $site);
        $this->requires($site, 'courses');
        $this->belongs($site, $enrollment);

        return \App\Services\Sites\CertificateService::pdf($enrollment);
    }

    private function itemArray(StudioItem $item): array
    {
        return [
            'id' => $item->id, 'role' => $item->role, 'kind' => $item->output_kind, 'status' => $item->status,
            'url' => $item->url(), 'text' => $item->text, 'error' => $item->error, 'tool' => $item->tool,
            'created_at' => $item->created_at?->toIso8601String(),
        ];
    }

    private function ready(string $role): bool
    {
        try {
            \App\Services\Ai\AiManager::resolve($role);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
