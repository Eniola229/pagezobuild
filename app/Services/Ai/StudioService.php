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
            if (! $e instanceof CreditsUnavailable) {
                Log::warning('Studio '.$tool.' failed', ['site' => $site?->slug, 'error' => $e->getMessage()]);
            }

            throw $e;
        }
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

        $prompt = $this->flyerPrompt($site, $product, $course, $brief, $kind, $images !== [], $purpose);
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

    /** Videos are slow: reserve credits now, queue the job, the person refreshes later. */
    private function queueVideo(StudioItem $item, User $user, ?Site $site, ?StoreProduct $product, ?Course $course, string $brief): void
    {
        ['model' => $model] = AiManager::resolve('video_promo');
        $usage = CreditLedger::reserve($user, 'video_promo', max(1, $model->credit_cost), $model->cost_micro_usd_per_call,
            'Ads video: '.mb_substr($item->prompt, 0, 80), $site?->id);

        $item->forceFill(['ai_usage_id' => $usage->id])->save();
        \App\Jobs\GenerateStudioVideo::dispatch($item->id, $usage->id);
    }

    /** Called by the queued job: script the video, generate it (from your picture when you gave one), store it. */
    public function runVideoJob(StudioItem $item, \App\Models\AiUsage $usage): void
    {
        $site = $item->site;
        $product = $item->product;
        $course = $item->course;
        $user = User::find($item->user_id);

        try {
            ['model' => $copyModel] = AiManager::resolve('marketing_copy');
            $copyUsage = CreditLedger::reserve($user, 'marketing_copy', max(1, $copyModel->credit_cost),
                $copyModel->estimateMicroUsd(900, 400), 'Video script', $site?->id);
            $script = AiManager::chat($copyModel, $this->scriptSystem(), $this->facts($site, $product, $course, (string) $item->brief));
            CreditLedger::charge($copyUsage, max(1, $copyModel->credit_cost), $script['tokens_in'], $script['tokens_out'],
                $copyModel->estimateMicroUsd($script['tokens_in'], $script['tokens_out']));

            $start = null;
            $pics = $this->loadImages((array) ($item->input_keys ?? []), 1);
            if ($pics !== []) {
                $start = 'data:'.$pics[0]['mime'].';base64,'.base64_encode($pics[0]['data']);
            }

            ['model' => $videoModel] = AiManager::resolve('video_promo');
            $subject = $product?->name ?? $course?->title ?? mb_substr((string) $item->brief, 0, 160);
            $video = AiManager::video($videoModel, 'Short '.$this->shapeText((string) ($item->size ?: 'landscape')).' ads video: '.$subject.'. Clean bright look, slow camera push-in, soft shadows'
                .($site ? ', brand accent colour '.($site->theme['color_accent'] ?? '#ff6b5b') : '').'. No text overlays, no watermarks. Scene idea: '
                .mb_substr(preg_replace('/\s+/', ' ', $script['text']), 0, 400), 5, $start);
            CreditLedger::charge($usage, max(1, $videoModel->credit_cost), 0, 0, $videoModel->cost_micro_usd_per_call);

            $key = $this->prefix($item->user_id, $site?->id).Str::uuid().'.mp4';
            $this->r2->put($key, $this->decodeDataUri($video['data_uri']), 'video/mp4');

            $item->forceFill(['status' => 'done', 'r2_key' => $key])->save();
        } catch (\Throwable $e) {
            CreditLedger::refund($usage, $e->getMessage());
            $item->forceFill(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 490)])->save();
            Log::warning('Studio video failed', ['item' => $item->id, 'error' => $e->getMessage()]);

            throw $e;
        }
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
        return "You write marketing copy for small businesses worldwide. Channel: {$channel}.\n"
            ."Rules: plain warm English; 3 variations separated by a line with only --- on it; each variation has a hook line then 1-2 body lines then a call to action; "
            ."use only the facts given (never invent prices, stock, reviews or statistics); no emojis; no hashtags spam (max 3 useful ones for instagram/tiktok).";
    }

    private function scriptSystem(): string
    {
        return 'You write 5-second video scripts for ads. Answer with one short scene description '
            .'(2 sentences max, camera movement plus what is shown). No emojis, no captions text.';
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
