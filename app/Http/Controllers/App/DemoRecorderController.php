<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AiUsage;
use App\Models\Site;
use App\Models\StudioItem;
use App\Models\User;
use App\Services\Ai\CreditLedger;
use App\Services\Ai\CreditsUnavailable;
use App\Services\Ai\DemoEditService;
use App\Services\R2Storage;
use App\Services\StorageUsage;
use App\Support\Feature;
use App\Support\VideoLength;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Demo video recorder: record or upload (max 1 min 30 sec), then optionally let AI edit it. */
class DemoRecorderController extends Controller
{
    use OwnsSite;

    public function __construct(private readonly R2Storage $r2)
    {
    }

    public function show(Request $request)
    {
        $user = $request->user();
        $sites = Site::where('user_id', $user->id)->orderBy('name')->get()->filter(fn ($s) => $s->admin_status !== 'suspended')->values();
        $site = $request->query('site') ? $sites->firstWhere('id', $request->query('site')) : null;
        $item = $request->query('item')
            ? StudioItem::where('user_id', $user->id)->where('role', 'screen_demo')->find($request->query('item'))
            : null;

        return view('app.sites.studio.recorder', [
            'site' => $site, 'r2' => $this->r2->configured(), 'item' => $item,
            'allowed' => Feature::enabled('demo_recorder', $user),
            'aiAllowed' => Feature::enabled('demo_ai_editor', $user),
            'videos' => CreditLedger::state($user, 'demo_videos_month'),
            'edits' => CreditLedger::state($user, 'demo_ai_edits_month'),
            'maxSeconds' => VideoLength::demo($user),
        ]);
    }

    public function presign(Request $request)
    {
        $user = $this->allowed($request);
        abort_unless($this->r2->configured(), 503, 'File storage is not set up yet.');
        $data = $request->validate([
            'mime' => ['required', 'in:video/webm,video/mp4'],
            'size' => ['required', 'integer', 'min:1'],
            'duration' => ['required', 'numeric', 'min:1', 'max:'.(VideoLength::demo($user) + 2)],
            'edit_id' => ['nullable', 'string'],
        ], ['duration.max' => 'Demo videos on your plan can be up to '.VideoLength::demo($user).' seconds.']);

        if (empty($data['edit_id']) && CreditLedger::state($user, 'demo_videos_month')['remaining'] < 1) {
            return response()->json(['message' => 'You have used all your demo videos for this month.'], 422);
        }
        if ($message = StorageUsage::refusal($user, (int) $data['size'])) {
            return response()->json(['message' => $message], 422);
        }

        $key = 'users/'.$user->id.'/studio/rec-'.Str::uuid().($data['mime'] === 'video/mp4' ? '.mp4' : '.webm');

        return response()->json(['key' => $key, 'upload_url' => $this->r2->presignPut($key, $data['mime'])]);
    }

    public function complete(Request $request)
    {
        $user = $this->allowed($request);
        $data = $request->validate([
            'key' => ['required', 'string', 'max:500'], 'title' => ['nullable', 'string', 'max:120'],
            'site_id' => ['nullable', 'string'], 'edit_id' => ['nullable', 'string'],
            'duration' => ['required', 'numeric', 'min:1', 'max:'.(VideoLength::demo($user) + 2)],
        ]);
        abort_unless(str_starts_with($data['key'], 'users/'.$user->id.'/studio/rec-') && ! str_contains($data['key'], '..'), 422, 'Unknown file.');
        abort_if(StudioItem::where('r2_key', $data['key'])->exists(), 422, 'Already saved.');
        $head = $this->r2->head($data['key']);
        abort_unless($head, 422, 'The upload did not arrive. Please try again.');

        // Check the REAL size: the browser's number is not proof.
        if ($message = StorageUsage::refusal($user, (int) $head['size'])) {
            $this->r2->delete($data['key']);

            return response()->json(['message' => $message], 422);
        }

        $site = ($data['site_id'] ?? '') !== '' ? Site::where('user_id', $user->id)->find($data['site_id']) : null;
        $fields = [
            'r2_key' => $data['key'], 'size_bytes' => (int) $head['size'], 'status' => 'done',
            'duration_seconds' => (int) round($data['duration']),
        ];

        if (! empty($data['edit_id'])) {
            $item = StudioItem::where('user_id', $user->id)->where('role', 'demo_edit')->where('status', 'draft')->findOrFail($data['edit_id']);
            $item->forceFill($fields + ['prompt' => $data['title'] ?: $item->prompt])->save();
        } else {
            $item = DB::transaction(function () use ($user, $site, $data, $fields) {
                User::whereKey($user->id)->lockForUpdate()->first();
                if (CreditLedger::state($user, 'demo_videos_month')['remaining'] < 1) {
                    return null;
                }
                AiUsage::create([
                    'user_id' => $user->id, 'site_id' => $site?->id, 'role' => 'screen_demo', 'status' => 'success',
                    'summary' => 'Demo video saved', 'month_key' => now()->format('Y-m'), 'started_at' => now(), 'finished_at' => now(),
                ]);

                return StudioItem::create($fields + [
                    'site_id' => $site?->id, 'user_id' => $user->id, 'role' => 'screen_demo',
                    'prompt' => $data['title'] ?? 'Demo video', 'output_kind' => 'video',
                ]);
            });
            if (! $item) {
                $this->r2->delete($data['key']);

                return response()->json(['message' => 'You have used all your demo videos for this month.'], 422);
            }
        }

        return response()->json(['ok' => true, 'id' => $item->id]);
    }

    public function aiEdit(Request $request, StudioItem $item)
    {
        $user = $this->allowed($request);
        abort_unless($item->user_id === $user->id && $item->role === 'screen_demo', 404);
        abort_unless(Feature::enabled('demo_ai_editor', $user), 403, 'AI demo editing is not on your plan.');
        $data = $request->validate([
            'duration' => ['required', 'numeric', 'min:1', 'max:'.(VideoLength::demo($user) + 2)],
            'captions' => ['required', 'boolean'],
            'instruction' => ['nullable', 'string', 'max:500'],
            'frames' => ['required', 'json', 'max:3000000'],
            'audio' => ['nullable', 'file', 'max:2048'],
        ]);
        $frames = collect(json_decode($data['frames'], true))
            ->filter(fn ($f) => is_array($f) && isset($f['t']) && is_string($f['data'] ?? null))->take(24)->values()->all();
        abort_if($frames === [], 422, 'The video could not be read.');
        $audio = $request->file('audio') ? base64_encode($request->file('audio')->getContent()) : null;

        set_time_limit(180);
        try {
            $plan = app(DemoEditService::class)->plan($user, $frames, $audio, (float) $data['duration'], (bool) $data['captions'], trim((string) ($data['instruction'] ?? '')));
        } catch (CreditsUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 402);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'The AI could not edit this video right now. You were not charged. Please try again.'], 502);
        }

        StudioItem::where('parent_id', $item->id)->where('status', 'draft')->delete();
        $draft = StudioItem::create([
            'site_id' => $item->site_id, 'user_id' => $user->id, 'parent_id' => $item->id, 'role' => 'demo_edit',
            'tool' => 'ai_demo_edit', 'output_kind' => 'video', 'status' => 'draft', 'prompt' => 'Edited: '.mb_substr((string) $item->prompt, 0, 100),
        ]);

        return response()->json(['plan' => $plan, 'edit_id' => $draft->id, 'left' => CreditLedger::state($user, 'demo_ai_edits_month')['remaining']]);
    }

    private function allowed(Request $request): User
    {
        abort_unless(Feature::enabled('demo_recorder', $request->user()), 403, 'The demo recorder is not on your plan.');

        return $request->user();
    }
}
