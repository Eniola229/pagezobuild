<?php

namespace App\Services\Ai;

use App\Models\Course;
use App\Models\Site;
use App\Models\StoreProduct;
use App\Models\StudioItem;
use App\Models\User;
use App\Services\R2Storage;
use App\Support\SiteMoney;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The AI marketing studio: flyers (image), ad/social copy (text), promo videos (video, queued because
 * providers take minutes) and picture tools (remove background, enhance).
 *
 * Nothing here needs a website, a product or a course. Describe what you want ("brief"), optionally add
 * pictures, and optionally connect a site, product or course so the real name and price are used.
 * Outputs are stored on R2 (under the site when one is connected, under the person otherwise) and recorded
 * in studio_items so they can be downloaded again or deleted.
 */
class StudioService
{
    public const IMAGE_TOOLS = ['remove_bg', 'enhance'];

    /** The creation that just failed in this request, so the page can show it as a failed card instead of reloading. */
    public ?StudioItem $lastFailed = null;

    public function __construct(private readonly R2Storage $r2)
    {
    }

    /**
     * @param  array{brief?: string, product?: ?StoreProduct, course?: ?Course, channel?: string, flyer_kind?: string, input_keys?: array<int,string>}  $o
     */
    public function make(User $user, ?Site $site, string $tool, array $o): StudioItem
    {
        $product = $o['product'] ?? null;
        $course = $o['course'] ?? null;
        $brief = trim((string) ($o['brief'] ?? ''));
        $keys = array_values($o['input_keys'] ?? []);

        $item = StudioItem::create([
            'site_id' => $site?->id, 'user_id' => $user->id,
            'role' => ['flyer' => 'flyer_generator', 'copy' => 'marketing_copy', 'video' => 'video_promo', 'remove_bg' => 'image_editor', 'enhance' => 'image_editor'][$tool],
            'tool' => $tool, 'product_id' => $product?->id, 'course_id' => $course?->id,
            'brief' => $brief !== '' ? $brief : null, 'size' => $this->sizeCode($o), 'input_keys' => $keys !== [] ? $keys : null,
            'output_kind' => ['flyer' => 'image', 'remove_bg' => 'image', 'enhance' => 'image', 'copy' => 'text', 'video' => 'video'][$tool],
            'duration_seconds' => $tool === 'video' ? $this->seconds($o['seconds'] ?? null) : null,
            'status' => 'pending', 'prompt' => $this->label($tool, $product, $course, $brief),
        ]);

        try {
            match ($tool) {
                'flyer' => $this->runFlyer($item, $user, $site, $product, $course, $brief, $this->sizeCode($o), $keys, trim((string) ($o['purpose'] ?? ''))),
                'copy' => $this->runCopy($item, $user, $site, $product, $course, $brief, (string) ($o['channel'] ?? 'instagram')),
                'video' => $this->queueVideo($item, $user, $site, $product, $course, $brief),
                default => $this->runImageTool($item, $user, $site, $tool, $keys[0] ?? ''),
            };

            return $item->fresh();
        } catch (\Throwable $e) {
            $item->forceFill(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 490)])->save();
            $this->lastFailed = $item->fresh();
            if (! $e instanceof CreditsUnavailable) {
                Log::warning('Studio '.$tool.' failed', ['site' => $site?->slug, 'error' => $e->getMessage()]);
            }

            throw $e;
        }
    }

    /**
     * Edit any finished creation. The result is a NEW item (the original stays as it was):
     *  - a picture is edited with the image-edit model,
     *  - copy is rewritten from your instruction,
     *  - a video is made again with your change (video models cannot edit a finished clip).
     */
    public function edit(User $user, StudioItem $source, string $instruction): StudioItem
    {
        $instruction = trim($instruction);
        $kind = $source->output_kind;
        $site = $source->site;
        $product = $source->product;
        $course = $source->course;

        $item = StudioItem::create([
            'site_id' => $source->site_id, 'user_id' => $user->id, 'parent_id' => $source->id,
            'role' => ['image' => 'image_editor', 'text' => 'marketing_copy', 'video' => 'video_promo'][$kind],
            'tool' => ['image' => 'edit_image', 'text' => 'edit_copy', 'video' => 'edit_video'][$kind],
            'product_id' => $source->product_id, 'course_id' => $source->course_id,
            'brief' => mb_substr($instruction, 0, 1500), 'size' => $source->size,
            'input_keys' => $kind === 'image' && $source->r2_key ? [$source->r2_key] : $source->input_keys,
            'output_kind' => $kind, 'status' => 'pending', 'duration_seconds' => $source->duration_seconds,
            'prompt' => 'Edit: '.mb_substr($instruction, 0, 90),
        ]);

        try {
            match ($kind) {
                'image' => $this->runImageEdit($item, $source, $user, $site, $instruction),
                'text' => $this->runCopyEdit($item, $source, $user, $site, $instruction),
                default => $this->queueVideoEdit($item, $source, $user, $site, $product, $course, $instruction),
            };

            return $item->fresh();
        } catch (\Throwable $e) {
            $item->forceFill(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 490)])->save();
            $this->lastFailed = $item->fresh();
            if (! $e instanceof CreditsUnavailable) {
                Log::warning('Studio edit failed', ['item' => $source->id, 'error' => $e->getMessage()]);
            }

            throw $e;
        }
    }

    private function runImageEdit(StudioItem $item, StudioItem $source, User $user, ?Site $site, string $instruction): void
    {
        $images = $this->loadImages([(string) $source->r2_key], 1);
        if ($images === []) {
            throw new \RuntimeException('That picture could not be read. Upload it again and retry.');
        }

        ['model' => $model, 'role' => $role] = $this->pictureModel();
        $usage = CreditLedger::reserve($user, $role === 'image_editor' ? 'image_editor' : 'flyer_generator', max(1, $model->credit_cost),
            $model->cost_micro_usd_per_call, 'Edit picture: '.mb_substr($instruction, 0, 80), $site?->id);

        $prompt = 'Edit this picture exactly as asked: '.$instruction.'. Keep everything else the same: the subject, layout, colours and any text that was not mentioned. '
            .'Crisp legible typography, no watermarks, no gibberish text.';

        try {
            $image = AiManager::imageEdit($model, $prompt, $images, ['transparent' => $source->tool === 'remove_bg']);
            $this->finishImage($item, $usage, $model, $image, null);
        } catch (\Throwable $e) {
            CreditLedger::refund($usage, $e->getMessage());

            throw $e;
        }
    }

    private function runCopyEdit(StudioItem $item, StudioItem $source, User $user, ?Site $site, string $instruction): void
    {
        ['model' => $model] = AiManager::resolve('marketing_copy');
        $usage = CreditLedger::reserve($user, 'marketing_copy', max(1, $model->credit_cost),
            $model->estimateMicroUsd(1500, 700), 'Edit copy: '.mb_substr($instruction, 0, 80), $site?->id);

        try {
            $r = AiManager::chat($model,
                AiSkills::text('marketing_copy_edit'),
                "Current copy:\n".$source->text."\n\nChange to make: ".$instruction."\n\nWrite the updated copy now.");
            CreditLedger::charge($usage, max(1, $model->credit_cost), $r['tokens_in'], $r['tokens_out'], $model->estimateMicroUsd($r['tokens_in'], $r['tokens_out']));
        } catch (\Throwable $e) {
            CreditLedger::refund($usage, $e->getMessage());

            throw $e;
        }

        $item->forceFill(['status' => 'done', 'text' => $r['text']])->save();
    }

    private function queueVideoEdit(StudioItem $item, StudioItem $source, User $user, ?Site $site, ?StoreProduct $product, ?Course $course, string $instruction): void
    {
        // The new video starts from what the first one was about, plus the change.
        $base = trim((string) ($source->brief ?: $source->prompt));
        $item->forceFill(['brief' => mb_substr(($base !== '' ? $base.'. ' : '').'Change for this version: '.$instruction, 0, 1500)])->save();

        $this->queueVideo($item, $user, $site, $product, $course, (string) $item->brief);
    }

    /** Raw bytes of stored pictures (private keys are fine: we read them server-side). */
    public function loadImages(array $keys, int $max = 4): array
    {
        $out = [];
        foreach (array_slice($keys, 0, $max) as $key) {
            $head = $this->r2->head($key);
            if (! $head || $head['size'] > 10 * 1024 * 1024) {
                continue;
            }
            $mime = in_array($head['type'], ['image/png', 'image/webp', 'image/jpeg'], true) ? $head['type'] : 'image/jpeg';
            $out[] = ['key' => $key, 'mime' => $mime, 'data' => $this->r2->get($key)];
        }

        return $out;
    }

    // ---- tools ---------------------------------------------------------------------

    private function runFlyer(StudioItem $item, User $user, ?Site $site, ?StoreProduct $product, ?Course $course, string $brief, string $kind, array $keys, string $purpose = ''): void
    {
        $images = $this->loadImages($keys);
        ['model' => $model, 'role' => $role] = $images !== [] ? $this->pictureModel() : ['model' => AiManager::resolve('flyer_generator')['model'], 'role' => 'flyer_generator'];

        $usage = CreditLedger::reserve($user, $role === 'image_editor' ? 'image_editor' : 'flyer_generator', max(1, $model->credit_cost),
            $model->cost_micro_usd_per_call, 'Flyer: '.mb_substr($item->prompt, 0, 80), $site?->id);

        $prompt = AiSkills::withExtras('flyer_generator', $this->flyerPrompt($site, $product, $course, $brief, $kind, $images !== [], $purpose));
        $note = null;
        if ($images !== [] && $model->provider === 'openai') {
            $image = AiManager::imageEdit($model, $prompt, $images);
        } else {
            $note = $images !== [] ? 'Your pictures were not used: the flyer model here cannot take pictures in. Ask the site owner to assign OpenAI gpt-image-1 to the Image tools role.' : null;
            $image = AiManager::image($model, $prompt);
        }

        $this->finishImage($item, $usage, $model, $image, $note);
    }

    private function runImageTool(StudioItem $item, User $user, ?Site $site, string $tool, string $key): void
    {
        $images = $this->loadImages($key !== '' ? [$key] : [], 1);
        if ($images === []) {
            throw new \RuntimeException('That picture could not be read. Upload it again and retry.');
        }

        ['model' => $model] = $this->pictureModel();
        $usage = CreditLedger::reserve($user, 'image_editor', max(1, $model->credit_cost), $model->cost_micro_usd_per_call,
            ($tool === 'remove_bg' ? 'Remove background' : 'Enhance picture'), $site?->id);

        $prompt = $tool === 'remove_bg'
            ? 'Remove the background completely. Keep the main subject exactly as it is, with clean edges, on a fully transparent background. Do not add anything.'
            : 'Enhance this photo: sharper details, balanced lighting and natural colours, remove noise and blur. Keep the subject and composition exactly the same. Do not add or remove objects.';

        $image = AiManager::imageEdit($model, $prompt, $images, ['transparent' => $tool === 'remove_bg']);
        $this->finishImage($item, $usage, $model, $image, null);
    }

    private function runCopy(StudioItem $item, User $user, ?Site $site, ?StoreProduct $product, ?Course $course, string $brief, string $channel): void
    {
        ['model' => $model] = AiManager::resolve('marketing_copy');
        $usage = CreditLedger::reserve($user, 'marketing_copy', max(1, $model->credit_cost),
            $model->estimateMicroUsd(1200, 600), ucfirst($channel).' copy: '.mb_substr($item->prompt, 0, 80), $site?->id);

        $r = AiManager::chat($model, $this->copySystem($channel), $this->facts($site, $product, $course, $brief)."\n\nWrite the copy now.");
        CreditLedger::charge($usage, max(1, $model->credit_cost), $r['tokens_in'], $r['tokens_out'], $model->estimateMicroUsd($r['tokens_in'], $r['tokens_out']));

        $item->forceFill(['status' => 'done', 'text' => $r['text']])->save();
    }

    /** Videos are slow: reserve credits now, queue the job, the page polls until it is done. */
    private function queueVideo(StudioItem $item, User $user, ?Site $site, ?StoreProduct $product, ?Course $course, string $brief): void
    {
        // The plan's maximum also applies to new versions of older, longer videos.
        $item->forceFill(['duration_seconds' => min($this->seconds($item->duration_seconds), \App\Support\VideoLength::ad($user))])->save();

        ['model' => $model] = AiManager::resolve('video_promo');
        $clips = count($this->clipLengths($model->model_id, $this->seconds($item->duration_seconds)));
        $usage = CreditLedger::reserve($user, 'video_promo', max(1, $model->credit_cost), $model->cost_micro_usd_per_call * $clips,
            'Ads video: '.mb_substr($item->prompt, 0, 80), $site?->id);

        $item->forceFill(['ai_usage_id' => $usage->id])->save();
        \App\Jobs\GenerateStudioVideo::dispatch($item->id, $usage->id);
    }

    /**
     * Called by the queued job. Video models make only a few seconds at a time, so a longer ad is made
     * as several clips, ONE per job run (safe on shared hosting). The job queues itself until all are done.
     */
    public function runVideoJob(StudioItem $item, \App\Models\AiUsage $usage): void
    {
        $site = $item->site;
        $user = User::find($item->user_id);
        $seconds = $this->seconds($item->duration_seconds);
        $segments = (array) ($item->segments ?? []);

        try {
            ['model' => $videoModel] = AiManager::resolve('video_promo');
            if ($segments === []) {
                $segments = $this->planScenes($item, $user, $this->clipLengths($videoModel->model_id, $seconds));
                $item->forceFill(['segments' => $segments])->save();
            }

            $n = null;
            foreach ($segments as $i => $s) {
                if (empty($s['key'])) {
                    $n = $i;
                    break;
                }
            }

            if ($n !== null) {
                // Your own picture opens the ad and closes it.
                $start = null;
                if ($n === 0 || $n === count($segments) - 1) {
                    $pics = $this->loadImages((array) ($item->input_keys ?? []), 1);
                    $start = $pics !== [] ? 'data:'.$pics[0]['mime'].';base64,'.base64_encode($pics[0]['data']) : null;
                }
                $video = AiManager::video($videoModel, $segments[$n]['scene'].' '.$this->shapeText((string) ($item->size ?: 'landscape')).' frame. Clean bright look'
                    .($site ? ', brand accent colour '.($site->theme['color_accent'] ?? '#ff6b5b') : '').'. No text overlays, no watermarks.', (int) $segments[$n]['length'], $start);

                $bin = $this->decodeDataUri($video['data_uri']);
                $key = $this->prefix($item->user_id, $site?->id).Str::uuid().'.mp4';
                $this->r2->put($key, $bin, 'video/mp4');
                $segments[$n]['key'] = $key;
                $item->forceFill(['segments' => $segments, 'size_bytes' => (int) $item->size_bytes + strlen($bin)])->save();
            }

            if (collect($segments)->contains(fn ($s) => empty($s['key']))) {
                \App\Jobs\GenerateStudioVideo::dispatch($item->id, $usage->id);

                return;
            }

            CreditLedger::charge($usage, max(1, $videoModel->credit_cost), 0, 0, $videoModel->cost_micro_usd_per_call * count($segments));
            $item->forceFill(['status' => 'done', 'r2_key' => $segments[0]['key']])->save();
        } catch (\Throwable $e) {
            foreach ($segments as $s) {
                if (! empty($s['key'])) {
                    rescue(fn () => $this->r2->delete($s['key']));
                }
            }
            CreditLedger::refund($usage, $e->getMessage());
            $item->forceFill(['status' => 'failed', 'segments' => null, 'size_bytes' => 0, 'error' => mb_substr($e->getMessage(), 0, 490)])->save();
            Log::warning('Studio video failed', ['item' => $item->id, 'error' => $e->getMessage()]);

            throw $e;
        }
    }

    private function planScenes(StudioItem $item, User $user, array $lengths): array
    {
        ['model' => $copy] = AiManager::resolve('marketing_copy');
        $usage = CreditLedger::reserve($user, 'marketing_copy', max(1, $copy->credit_cost),
            $copy->estimateMicroUsd(900, 900), 'Video script', $item->site_id);
        try {
            $script = AiManager::chat($copy, AiSkills::text('video_script', [
                'clips' => count($lengths), 'seconds' => $this->seconds($item->duration_seconds),
                'shape' => $this->shapeText((string) ($item->size ?: 'landscape')),
            ]), $this->facts($item->site, $item->product, $item->course, (string) $item->brief));
        } catch (\Throwable $e) {
            CreditLedger::refund($usage, $e->getMessage());

            throw $e;
        }
        CreditLedger::charge($usage, max(1, $copy->credit_cost), $script['tokens_in'], $script['tokens_out'],
            $copy->estimateMicroUsd($script['tokens_in'], $script['tokens_out']));

        preg_match_all('/^\W*SCENE\s*\d+\s*[:.\-]\s*(.+)$/mi', $script['text'], $m);
        $scenes = $m[1] !== [] ? $m[1] : [preg_replace('/\s+/', ' ', $script['text'])];

        $out = [];
        foreach ($lengths as $i => $length) {
            $out[] = ['length' => $length, 'scene' => mb_substr(trim($scenes[$i] ?? end($scenes)), 0, 500), 'key' => null];
        }

        return $out;
    }

    /** Kling makes 5 or 10 second clips; other models are treated as about 6 seconds each. */
    private function clipLengths(string $modelId, int $seconds): array
    {
        if (! str_contains($modelId, 'kling')) {
            return array_fill(0, (int) ceil($seconds / 6), 6);
        }
        $out = array_fill(0, intdiv($seconds, 10), 10);
        if ($seconds % 10) {
            $out[] = $seconds % 10 <= 5 ? 5 : 10;
        }

        return $out;
    }

    private function seconds(mixed $value): int
    {
        return max((int) config('pagezo_video.ad_min_seconds'), min((int) config('pagezo_video.ad_max_seconds'), (int) ($value ?: config('pagezo_video.ad_default_seconds'))));
    }

    // ---- helpers -------------------------------------------------------------------

    /** The model for picture-in work: the Image tools role, else the flyer model. */
    private function pictureModel(): array
    {
        try {
            return ['model' => AiManager::resolve('image_editor')['model'], 'role' => 'image_editor'];
        } catch (\Throwable) {
            return ['model' => AiManager::resolve('flyer_generator')['model'], 'role' => 'flyer_generator'];
        }
    }

    private function finishImage(StudioItem $item, \App\Models\AiUsage $usage, $model, array $image, ?string $note): void
    {
        $bin = $this->decodeDataUri($image['data_uri']);
        $isPng = str_contains($image['data_uri'], 'image/png');
        $key = $this->prefix($item->user_id, $item->site_id).Str::uuid().($isPng ? '.png' : '.jpg');
        $this->r2->put($key, $bin, $isPng ? 'image/png' : 'image/jpeg');
        $item->forceFill(['size_bytes' => strlen($bin)]);

        CreditLedger::charge($usage, max(1, $model->credit_cost), $image['tokens_in'], $image['tokens_out'],
            $model->estimateMicroUsd($image['tokens_in'], $image['tokens_out']));

        $item->forceFill(['status' => 'done', 'r2_key' => $key, 'text' => $note])->save();
    }

    /** square | landscape | portrait | WxH (custom). Old values from the previous form are mapped. */
    private function sizeCode(array $o): string
    {
        $s = (string) ($o['size'] ?? '');
        if ($s === '' && ($o['flyer_kind'] ?? '') === 'status') {
            $s = 'portrait';
        }
        if (preg_match('/^\d{3,4}x\d{3,4}$/', $s) || in_array($s, ['square', 'landscape', 'portrait'], true)) {
            return $s;
        }

        return 'square';
    }

    private function shapeText(string $code): string
    {
        if (preg_match('/^(\d+)x(\d+)$/', $code, $m)) {
            return 'custom '.$m[1].' by '.$m[2].' pixel ('.round($m[1] / max(1, $m[2]), 2).':1)';
        }

        return ['square' => 'square 1:1', 'landscape' => 'wide landscape 16:9', 'portrait' => 'tall portrait 9:16'][$code] ?? 'square 1:1';
    }

    private function prefix(string $userId, ?string $siteId): string
    {
        return $siteId ? 'sites/'.$siteId.'/studio/' : 'users/'.$userId.'/studio/';
    }

    private function label(string $tool, ?StoreProduct $product, ?Course $course, string $brief): string
    {
        $what = $product?->name ?? $course?->title ?? mb_substr($brief, 0, 70);

        return match ($tool) {
            'flyer' => 'Flyer'.($what !== '' ? ': '.$what : ''),
            'copy' => 'Ad copy'.($what !== '' ? ': '.$what : ''),
            'video' => 'Ads video'.($what !== '' ? ': '.$what : ''),
            'remove_bg' => 'Background removed',
            default => 'Enhanced picture',
        };
    }

    private function facts(?Site $site, ?StoreProduct $product, ?Course $course, string $brief): string
    {
        $lines = [];
        if ($site) {
            $lines[] = 'Business: '.$site->name;
        }
        $target = $product ?? $course;
        if ($target) {
            $lines[] = ($product ? 'Product: ' : 'Course: ').($target->name ?? $target->title);
            if ($site && isset($target->price_minor)) {
                $lines[] = 'Price: '.($target->price_minor > 0 ? SiteMoney::format((int) $target->price_minor, SiteMoney::siteCurrency($site)) : 'Free');
            }
            if (($target->description ?? '') !== '') {
                $lines[] = 'Description: '.mb_substr((string) $target->description, 0, 400);
            }
        }
        if ($site) {
            $lines[] = 'How to buy: '.($site->whatsappNumber() ? 'WhatsApp +'.$site->whatsappNumber() : 'DM us').' | Site: '.$site->publicUrl();
        }
        if ($brief !== '') {
            $lines[] = 'What the customer wants: '.$brief;
        }

        return implode("\n", $lines);
    }

    private function flyerPrompt(?Site $site, ?StoreProduct $product, ?Course $course, string $brief, string $kind, bool $hasPictures, string $purpose = ''): string
    {
        $shape = $this->shapeText($kind).' layout';
        $about = [];
        if ($product && $site) {
            $about[] = 'Bold headline "'.$product->name.'" and a price tag showing "'.SiteMoney::format((int) $product->price_minor, SiteMoney::siteCurrency($site)).'"';
        } elseif ($course) {
            $about[] = 'Bold headline "'.$course->title.'"';
        }
        if ($purpose !== '') {
            $about[] = 'What the flyer is for: '.$purpose;
        }
        if ($brief !== '') {
            $about[] = 'What it is about: '.$brief;
        }
        if ($about === []) {
            $about[] = 'A friendly general promo';
        }

        return 'Design a clean, modern '.$shape.' promo flyer. '.implode('. ', $about).'. '
            .($hasPictures ? 'Use the supplied picture(s) as the main visual and keep them recognisable. ' : '')
            .($site ? 'Small "Order on WhatsApp" badge, brand accent colour '.($site->theme['color_accent'] ?? '#ff6b5b').'. ' : '')
            .'Generous whitespace, flat vector style, crisp legible typography. No logos you were not given, no watermarks, no gibberish text.';
    }

    private function copySystem(string $channel): string
    {
        return AiSkills::text('marketing_copy', ['channel' => $channel]);
    }

    private function decodeDataUri(string $uri): string
    {
        if (! preg_match('#^data:([^;]+);base64,#', $uri, $m)) {
            throw new \RuntimeException('The generated file came back unreadable.');
        }

        $bin = base64_decode(substr($uri, strlen($m[0])), true);
        if ($bin === false || $bin === '') {
            throw new \RuntimeException('The generated file came back empty.');
        }

        return $bin;
    }
}
