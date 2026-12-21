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

        // The page asks for this every few seconds while something is being made, so it never has to reload.
        if ($request->expectsJson()) {
            return $this->poll($request);
        }

        return $this->render($request, $site, $sites);
    }

    /** Fresh status for the creations the page is waiting on (?ids=a,b,c), plus what is left of the plan. */
    private function poll(Request $request)
    {
        $user = $request->user();
        $ids = array_slice(array_filter(explode(',', (string) $request->query('ids'))), 0, 30);
        $items = $ids === [] ? collect() : StudioItem::where('user_id', $user->id)->whereIn('id', $ids)->with('product', 'course', 'site')->get();
        $items->each(fn ($i) => $this->expireIfStuck($i));

        return response()->json([
            'items' => $items->map(fn ($i) => $this->itemArray($i->fresh(['product', 'course', 'site'])))->values(),
            'credits' => $this->creditsArray($user),
        ]);
    }

    /** A creation that never finished (queue stopped, server restarted) must not say "making" forever. */
    private function expireIfStuck(StudioItem $item): void
    {
        if ($item->status !== 'pending') {
            return;
        }
        $limit = $item->output_kind === 'video' ? 45 : 10;
        if ($item->updated_at && $item->updated_at->lt(now()->subMinutes($limit))) {
            $item->forceFill(['status' => 'failed', 'error' => 'This took too long and was stopped. You were not charged. Please try again.'])->save();
            if ($item->ai_usage_id && ($usage = \App\Models\AiUsage::find($item->ai_usage_id)) && $usage->status === 'reserved') {
                \App\Services\Ai\CreditLedger::refund($usage, 'Stopped: took too long.');
            }
        }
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
        return view('app.sites.studio.index', [
            'site' => $site,
            'sites' => $sites,
            // Oldest first, like a chat: the newest creation is at the bottom.
            'items' => StudioItem::where('user_id', $user->id)->where('status', '!=', 'draft')->with('product', 'course', 'site')->latest()->limit(60)->get()
                ->each(fn ($i) => $this->expireIfStuck($i))->reverse()->map(fn ($i) => $this->itemArray($i->fresh(['product', 'course', 'site'])))->values(),
            // Every website's products and courses, so switching website never reloads the page.
            'catalog' => $sites->map(fn ($s) => [
                'id' => $s->id, 'name' => $s->name,
                'products' => $s->storeProducts()->where('active', true)->orderBy('name')->limit(100)->get()->map(fn ($p) => [
                    'id' => $p->id, 'name' => $p->name,
                    'images' => collect(array_merge($p->image_key ? [$p->image_key] : [], (array) ($p->images ?? [])))->unique()->take(8)->map(fn ($k) => ['key' => $k, 'url' => ImageUploads::publicUrl($k)])->values()->all(),
                ])->values(),
                'courses' => $s->courses()->orderBy('title')->limit(100)->get()->map(fn ($c) => [
                    'id' => $c->id, 'name' => $c->title,
                    'images' => collect(array_merge($c->cover_key ? [$c->cover_key] : [], (array) ($c->images ?? [])))->unique()->take(8)->map(fn ($k) => ['key' => $k, 'url' => ImageUploads::publicUrl($k)])->values()->all(),
                ])->values(),
            ])->values(),
            'assets' => \App\Models\SiteMedia::where('user_id', $user->id)->where('kind', 'image')->latest()->limit(60)->get()
                ->map(fn ($m) => ['key' => $m->r2_key, 'url' => $m->url()])->values(),
            'credits' => $this->creditsArray($user),
            'adMax' => \App\Support\VideoLength::ad($user),
            'demoMax' => \App\Support\VideoLength::demo($user),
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
                'demo' => \App\Support\Feature::enabled('demo_recorder', $user),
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
            'seconds' => ['nullable', 'integer', 'min:5', 'max:'.config('pagezo_video.ad_max_seconds')],
            'channel' => ['nullable', 'in:instagram,tiktok,whatsapp,facebook'],
            'flyer_kind' => ['nullable', 'in:square,status'],
            'size' => ['nullable', 'string', 'max:30', 'regex:/^(square|landscape|portrait|\d{3,4}x\d{3,4})$/'],
            'purpose' => ['nullable', 'string', 'max:300'],
            'input_keys' => ['nullable', 'array', 'max:6'],
            'input_keys.*' => ['string', 'max:500'],
            'edit_of' => ['nullable', 'string'],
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
        if (($data['edit_of'] ?? '') === '' && in_array($kind, ['flyer', 'copy', 'video'], true) && $brief === '' && ! $product && ! $course && $keys === []) {
            return response()->json(['message' => 'Tell the studio what it is about first (a few words is enough).'], 422);
        }

        // Seconds typed in the box win; otherwise read "30 seconds" or "1 minute" from the description.
        $seconds = $data['seconds'] ?? null;
        if (! $seconds && preg_match('/(\d+(?:\.\d+)?)\s*-?\s*(seconds?|secs?|minutes?|mins?)\b/i', $brief, $m)) {
            $seconds = (int) round($m[1] * (str_starts_with(strtolower($m[2]), 'm') ? 60 : 1));
        }
        $adMax = \App\Support\VideoLength::ad($user);
        if ($kind === 'video' && $seconds > $adMax) {
            return response()->json(['message' => 'Ads videos on your plan can be up to '.$adMax.' seconds. Please choose a shorter length.'], 422);
        }

        $studio = app(StudioService::class);
        $made = [];

        // Editing a creation: same tool family as the original, with what to change in "brief".
        $source = null;
        if (($data['edit_of'] ?? '') !== '') {
            $source = StudioItem::where('user_id', $user->id)->with('product', 'course', 'site')->find($data['edit_of']);
            abort_unless($source, 404);
            if (! $source->isEditable()) {
                return response()->json(['message' => 'That one cannot be edited here. Make a new one instead.'], 422);
            }
            if ($brief === '') {
                return response()->json(['message' => 'Tell me what to change first (a few words is enough).'], 422);
            }
            $family = ['image' => 'flyer', 'text' => 'copy', 'video' => 'video'][$source->output_kind];
            if ($kind !== $family) {
                return response()->json(['message' => 'That edit does not match the creation you chose.'], 422);
            }
        }

        try {
            if ($source) {
                $made[] = $studio->edit($user, $source, $brief);
            } elseif (in_array($kind, ['remove_bg', 'enhance'], true)) {
                // One result per picture, so each can be downloaded on its own.
                foreach (array_slice($keys, 0, 4) as $key) {
                    $made[] = $studio->make($user, $site, $kind, ['input_keys' => [$key]]);
                }
            } else {
                $made[] = $studio->make($user, $site, $kind, [
                    'brief' => $brief, 'seconds' => $seconds, 'product' => $product, 'course' => $course, 'channel' => $data['channel'] ?? 'instagram',
                    'flyer_kind' => $data['flyer_kind'] ?? 'square', 'size' => $data['size'] ?? null, 'purpose' => $data['purpose'] ?? '', 'input_keys' => $keys,
                ]);
            }
        } catch (CreditsUnavailable $e) {
            return response()->json(['message' => $this->userSafe($e->getMessage()), 'items' => array_map(fn ($i) => $this->itemArray($i), $made), 'failed' => $studio->lastFailed ? $this->itemArray($studio->lastFailed) : null, 'credits' => $this->creditsArray($user)], 402);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => $this->friendly($e), 'items' => array_map(fn ($i) => $this->itemArray($i), $made), 'failed' => $studio->lastFailed ? $this->itemArray($studio->lastFailed) : null, 'credits' => $this->creditsArray($user)], 502);
        }

        return response()->json(['ok' => true, 'items' => array_map(fn ($i) => $this->itemArray($i), $made), 'credits' => $this->creditsArray($user)]);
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

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Output deleted.');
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
        StudioItem::where('parent_id', $item->id)->where('status', 'draft')->delete();
        $keys = array_unique(array_filter([$item->r2_key, ...array_column((array) $item->segments, 'key')]));
        foreach ($keys as $key) {
            rescue(fn () => app(\App\Services\R2Storage::class)->delete($key));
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
        return $this->userSafe($e->getMessage());
    }

    /**
     * Only messages about the person's own plan or input are shown as written.
     * Anything about our side (API keys, provider errors, platform credit or
     * spending limits) is replaced by a calm message. The real error stays in
     * the logs and the admin AI usage list.
     */
    private function userSafe(?string $m): ?string
    {
        if ($m === null || $m === '') {
            return $m;
        }
        foreach (['You have used all your', 'is not on your plan', 'could not be read', 'Tell me what to change', 'took too long and was stopped', 'cannot be edited'] as $ok) {
            if (str_contains($m, $ok)) {
                return $m;
            }
        }

        return 'There seems to be an issue on our end. Please try again in a little while.';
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
            'id' => $item->id, 'site_id' => $item->site_id, 'role' => $item->role, 'kind' => $item->output_kind, 'status' => $item->status,
            'url' => $item->url(), 'text' => $item->text, 'error' => $this->userSafe($item->error), 'tool' => $item->tool,
            'prompt' => $item->prompt, 'brief' => $item->brief, 'size' => $item->size, 'parent_id' => $item->parent_id,
            'about' => $item->product?->name ?? $item->course?->title, 'site' => $item->site?->name,
            'editable' => $item->isEditable(),
            'seconds' => $item->duration_seconds,
            'clips' => $item->status === 'done' && $item->segments
                ? array_values(array_map(fn ($s) => rtrim((string) config('r2.public_url'), '/').'/'.$s['key'], array_filter($item->segments, fn ($s) => ! empty($s['key']))))
                : [],
            'created_at' => $item->created_at?->toIso8601String(),
        ];
    }

    /** What is left of the plan, for the little counters in the studio. */
    private function creditsArray($user): array
    {
        $c = \App\Services\Ai\CreditLedger::summary($user);

        return [
            'ai' => ['left' => $c['credits']['remaining'], 'limit' => $c['credits']['limit']],
            'videos' => ['left' => $c['videos']['remaining'], 'limit' => $c['videos']['limit']],
            'flyers' => ['left' => $c['flyers']['remaining'], 'limit' => $c['flyers']['limit']],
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
