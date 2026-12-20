<?php

namespace App\Services\Ai;

use App\Models\AiModel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Calls the model assigned to a role in Admin > AI Models. Providers speak
 * different shapes, so this one class knows all of them (OpenAI-compatible
 * chat, Anthropic, Google Gemini, OpenAI images, Together images, Replicate
 * video/images, OpenAI/ElevenLabs audio). No model id is ever hardcoded in
 * feature code: features only pass a role name.
 */
class AiManager
{
    /** @return array{model: AiModel, assignment: string} or throws Missing */
    public static function resolve(string $role): array
    {
        $assignments = \App\Models\AiRoleAssignment::query()->pluck('primary_model_id', 'role')->all();
        $fallbacks = \App\Models\AiRoleAssignment::query()->pluck('fallback_model_id', 'role')->all();

        foreach ([$assignments[$role] ?? null, $fallbacks[$role] ?? null] as $modelId) {
            if ($modelId && ($m = AiModel::find($modelId)) && $m->is_active) {
                return ['model' => $m, 'assignment' => $modelId === ($assignments[$role] ?? null) ? 'primary' : 'fallback'];
            }
        }

        // Last resort: any active model of the right kind (owner has not assigned yet).
        $kind = config('ai.roles.'.$role.'.kind', 'chat');
        if ($m = AiModel::where('kind', $kind)->where('is_active', true)->first()) {
            return ['model' => $m, 'assignment' => 'default'];
        }

        throw new Missing('No AI model is assigned to "'.$role.'" yet. Add a provider key and model in Admin, AI Models.');
    }

    /**
     * Chat (text) call. $system is the instructions, $prompt the user content.
     * $images: [['mime' => 'image/jpeg', 'data' => base64]] for vision models.
     * @return array{text: string, tokens_in: int, tokens_out: int}
     */
    public static function chat(AiModel $model, string $system, string $prompt, array $images = []): array
    {
        $key = AiCredentials::get($model->provider);
        if (! $key) {
            throw new Missing('No API key saved for '.$model->providerLabel().'. Add it in Admin, AI Settings.');
        }

        $base = config('ai.providers.'.$model->provider.'.chat_base');

        return match ($model->provider) {
            'anthropic' => self::anthropicChat($base, $key, $model, $system, $prompt, $images),
            'google' => self::googleChat($base, $key, $model, $system, $prompt, $images),
            default => self::openAiChat($base, $key, $model, $system, $prompt, $images),
        };
    }

    /**
     * Image generation. Returns a data URI (image/png or jpeg).
     * @return array{data_uri: string, tokens_in: int, tokens_out: int}
     */
    public static function image(AiModel $model, string $prompt): array
    {
        $key = AiCredentials::get($model->provider);
        if (! $key) {
            throw new Missing('No API key saved for '.$model->providerLabel().'. Add it in Admin, AI Settings.');
        }

        if ($model->provider === 'openai') {
            $r = Http::withToken($key)->timeout(config('ai.timeout_seconds'))->post('https://api.openai.com/v1/images/generations', [
                'model' => $model->model_id, 'prompt' => $prompt, 'n' => 1, 'size' => '1024x1024',
            ])->throw()->json();

            $item = $r['data'][0] ?? null;
            if (isset($item['b64_json'])) {
                return ['data_uri' => 'data:image/png;base64,'.$item['b64_json'], 'tokens_in' => 0, 'tokens_out' => 0];
            }
            if (isset($item['url'])) {
                $bytes = Http::timeout(config('ai.timeout_seconds'))->get($item['url'])->body();

                return ['data_uri' => 'data:image/png;base64,'.base64_encode($bytes), 'tokens_in' => 0, 'tokens_out' => 0];
            }

            throw new Failure('The image came back empty.');
        }

        if ($model->provider === 'together') {
            $r = Http::withToken($key)->timeout(config('ai.timeout_seconds'))->post('https://api.together.xyz/v1/images/generations', [
                'model' => $model->model_id, 'prompt' => $prompt, 'width' => 1024, 'height' => 1024, 'steps' => 4, 'n' => 1,
            ])->throw()->json();

            $b64 = $r['data'][0]['b64_json'] ?? ($r['data'][0]['image_base64'] ?? null);
            if ($b64) {
                return ['data_uri' => 'data:image/png;base64,'.$b64, 'tokens_in' => 0, 'tokens_out' => 0];
            }

            throw new Failure('The image came back empty.');
        }

        if ($model->provider === 'replicate') {
            // model_id like "black-forest-labs/flux-schnell"
            $r = Http::withToken($key)->timeout(config('ai.timeout_seconds'))
                ->post('https://api.replicate.com/v1/models/'.$model->model_id.'/predictions', ['input' => ['prompt' => $prompt, 'output_format' => 'jpg']])
                ->throw()->json();
            $out = self::awaitReplicate($key, $r);
            $url = is_array($out) ? ($out[0] ?? null) : $out;
            if (is_string($url) && str_starts_with($url, 'http')) {
                $bytes = Http::timeout(config('ai.timeout_seconds'))->get($url)->body();

                return ['data_uri' => 'data:image/jpeg;base64,'.base64_encode($bytes), 'tokens_in' => 0, 'tokens_out' => 0];
            }

            throw new Failure('The image came back empty.');
        }

        throw new Failure('The "'.$model->provider.'" provider does not make images.');
    }

    /**
     * Video generation (Batch B uses this; built now so Admin AI Models is complete).
     * Returns an mp4 data URI. Long-running: waits for the provider to finish.
     * @return array{data_uri: string, tokens_in: int, tokens_out: int}
     */
    /**
     * Picture in, picture out: remove a background, enhance a photo, or compose a flyer around your own pictures.
     *
     * @param  array<int, array{data: string, mime: string}>  $images  raw bytes
     * @param  array{transparent?: bool}  $options
     */
    public static function imageEdit(AiModel $model, string $prompt, array $images, array $options = []): array
    {
        $key = AiCredentials::get($model->provider);
        if (! $key) {
            throw new Missing('No API key saved for '.$model->providerLabel().'. Add it in Admin, AI Settings.');
        }
        if ($images === []) {
            throw new Failure('There is no picture to work on.');
        }

        if ($model->provider === 'openai') {
            $req = Http::withToken($key)->timeout(config('ai.timeout_seconds'))->asMultipart();
            foreach (array_slice($images, 0, 4) as $i => $img) {
                $ext = str_contains($img['mime'], 'png') ? 'png' : (str_contains($img['mime'], 'webp') ? 'webp' : 'jpg');
                $req = $req->attach('image[]', $img['data'], 'image'.$i.'.'.$ext, ['Content-Type' => $img['mime']]);
            }
            $fields = [['name' => 'model', 'contents' => $model->model_id], ['name' => 'prompt', 'contents' => $prompt]];
            if (str_starts_with($model->model_id, 'gpt-image')) {
                $fields[] = ['name' => 'size', 'contents' => '1024x1024'];
                if (! empty($options['transparent'])) {
                    $fields[] = ['name' => 'background', 'contents' => 'transparent'];
                    $fields[] = ['name' => 'output_format', 'contents' => 'png'];
                }
            }
            $r = $req->post('https://api.openai.com/v1/images/edits', $fields)->throw()->json();
            $item = $r['data'][0] ?? null;
            if (isset($item['b64_json'])) {
                return ['data_uri' => 'data:image/png;base64,'.$item['b64_json'], 'tokens_in' => 0, 'tokens_out' => 0];
            }
            if (isset($item['url'])) {
                return ['data_uri' => 'data:image/png;base64,'.base64_encode(Http::timeout(config('ai.timeout_seconds'))->get($item['url'])->body()), 'tokens_in' => 0, 'tokens_out' => 0];
            }

            throw new Failure('The picture came back empty.');
        }

        if ($model->provider === 'replicate') {
            $first = $images[0];
            $uri = 'data:'.$first['mime'].';base64,'.base64_encode($first['data']);
            // Editing models (Kontext and friends) want a prompt; background removers and upscalers want just the image.
            $input = preg_match('/kontext|edit|instruct|banana|qwen/i', $model->model_id)
                ? ['prompt' => $prompt, 'input_image' => $uri, 'image' => $uri]
                : ['image' => $uri];
            $r = Http::withToken($key)->timeout(60)
                ->post('https://api.replicate.com/v1/models/'.$model->model_id.'/predictions', ['input' => $input])
                ->throw()->json();
            $out = self::awaitReplicate($key, $r, 300);
            $url = is_array($out) ? ($out[0] ?? null) : $out;
            if (is_string($url) && str_starts_with($url, 'http')) {
                $resp = Http::timeout(config('ai.timeout_seconds'))->get($url);
                $mime = explode(';', (string) $resp->header('Content-Type'))[0] ?: 'image/png';

                return ['data_uri' => 'data:'.$mime.';base64,'.base64_encode($resp->body()), 'tokens_in' => 0, 'tokens_out' => 0];
            }

            throw new Failure('The picture came back empty.');
        }

        throw new Failure('The "'.$model->provider.'" provider cannot edit pictures. Ask the site owner to assign an OpenAI (gpt-image-1) or Replicate model to the image tools.');
    }

    public static function video(AiModel $model, string $prompt, int $seconds = 5, ?string $startImage = null): array
    {
        $key = AiCredentials::get($model->provider);
        if (! $key) {
            throw new Missing('No API key saved for '.$model->providerLabel().'. Add it in Admin, AI Settings.');
        }

        if ($model->provider !== 'replicate') {
            throw new Failure('Video generation currently works through Replicate. Assign a Replicate model to the ads video role.');
        }

        // model_id like "kwaivgi/kling-v1.6-standard"
        $r = Http::withToken($key)->timeout(60)
            ->post('https://api.replicate.com/v1/models/'.$model->model_id.'/predictions', ['input' => ['prompt' => $prompt, 'duration' => $seconds] + ($startImage ? ['start_image' => $startImage] : [])])
            ->throw()->json();
        $out = self::awaitReplicate($key, $r, 600);
        $url = is_array($out) ? ($out[0] ?? null) : $out;
        if (is_string($url) && str_starts_with($url, 'http')) {
            $bytes = Http::timeout(300)->get($url)->body();

            return ['data_uri' => 'data:video/mp4;base64,'.base64_encode($bytes), 'tokens_in' => 0, 'tokens_out' => 0];
        }

        throw new Failure('The video came back empty.');
    }

    /** Voiceover: returns an audio/mpeg data URI. */
    public static function speech(AiModel $model, string $text): array
    {
        $key = AiCredentials::get($model->provider);
        if (! $key) {
            throw new Missing('No API key saved for '.$model->providerLabel().'. Add it in Admin, AI Settings.');
        }

        if ($model->provider === 'openai') {
            $r = Http::withToken($key)->timeout(config('ai.timeout_seconds'))->post('https://api.openai.com/v1/audio/speech', [
                'model' => $model->model_id, 'voice' => 'alloy', 'input' => mb_substr($text, 0, 4000),
            ]);
            if (! $r->successful()) {
                throw new Failure('Speech failed: '.self::brief($r->body()));
            }

            return ['data_uri' => 'data:audio/mpeg;base64,'.base64_encode($r->body()), 'tokens_in' => 0, 'tokens_out' => 0];
        }

        if ($model->provider === 'elevenlabs') {
            $voice = '21m00Tcm4TlvDq8ikWAM'; // Rachel, their default public voice
            $r = Http::withHeaders(['xi-api-key' => $key])->timeout(config('ai.timeout_seconds'))
                ->post('https://api.elevenlabs.io/v1/text-to-speech/'.$voice, ['text' => mb_substr($text, 0, 4000), 'model_id' => $model->model_id]);
            if (! $r->successful()) {
                throw new Failure('Speech failed: '.self::brief($r->body()));
            }

            return ['data_uri' => 'data:audio/mpeg;base64,'.base64_encode($r->body()), 'tokens_in' => 0, 'tokens_out' => 0];
        }

        throw new Failure('The "'.$model->provider.'" provider does not do voiceover.');
    }

    // ---- provider shapes ------------------------------------------------------

    private static function openAiChat(string $base, string $key, AiModel $m, string $system, string $prompt, array $images): array
    {
        $content = [];
        $hasImages = count($images) > 0;
        if ($hasImages) {
            $content[] = ['type' => 'text', 'text' => $prompt];
            foreach ($images as $im) {
                $content[] = ['type' => 'image_url', 'image_url' => ['url' => 'data:'.$im['mime'].';base64,'.$im['data']]];
            }
        }

        $body = [
            'model' => $m->model_id,
            'messages' => array_values(array_filter([
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $hasImages ? $content : $prompt],
            ])),
            'max_tokens' => config('ai.max_output_tokens'),
        ];

        $r = Http::withToken($key)->timeout(config('ai.timeout_seconds'))->post(rtrim($base, '/').'/chat/completions', $body);
        if (! $r->successful()) {
            throw new Failure($m->providerLabel().' refused the request: '.self::brief($r->body()));
        }

        $j = $r->json();
        $text = $j['choices'][0]['message']['content'] ?? null;
        if (! is_string($text) || $text === '') {
            throw new Failure('The model answered with nothing usable.');
        }

        return ['text' => $text, 'tokens_in' => (int) ($j['usage']['prompt_tokens'] ?? 0), 'tokens_out' => (int) ($j['usage']['completion_tokens'] ?? 0)];
    }

    private static function anthropicChat(string $base, string $key, AiModel $m, string $system, string $prompt, array $images): array
    {
        $content = [];
        if ($images) {
            foreach ($images as $im) {
                $content[] = ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $im['mime'], 'data' => $im['data']]];
            }
            $content[] = ['type' => 'text', 'text' => $prompt];
        }

        $body = [
            'model' => $m->model_id, 'max_tokens' => config('ai.max_output_tokens'), 'system' => $system,
            'messages' => [['role' => 'user', 'content' => $images ? $content : $prompt]],
        ];

        $r = Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])
            ->timeout(config('ai.timeout_seconds'))->post(rtrim($base, '/').'/messages', $body);
        if (! $r->successful()) {
            throw new Failure($m->providerLabel().' refused the request: '.self::brief($r->body()));
        }

        $j = $r->json();
        $text = collect($j['content'] ?? [])->where('type', 'text')->pluck('text')->implode("\n");
        if (! $text) {
            throw new Failure('The model answered with nothing usable.');
        }

        return ['text' => $text, 'tokens_in' => (int) ($j['usage']['input_tokens'] ?? 0), 'tokens_out' => (int) ($j['usage']['output_tokens'] ?? 0)];
    }

    private static function googleChat(string $base, string $key, AiModel $m, string $system, string $prompt, array $images): array
    {
        $parts = [];
        if ($images) {
            foreach ($images as $im) {
                $parts[] = ['inline_data' => ['mime_type' => $im['mime'], 'data' => $im['data']]];
            }
        }
        $parts[] = ['text' => $prompt];

        $body = [
            'system_instruction' => ['parts' => [['text' => $system]]],
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => ['maxOutputTokens' => config('ai.max_output_tokens'), 'temperature' => 0.7],
        ];

        $r = Http::withHeaders(['x-goog-api-key' => $key])->timeout(config('ai.timeout_seconds'))
            ->post(rtrim($base, '/').'/models/'.$m->model_id.':generateContent', $body);
        if (! $r->successful()) {
            throw new Failure($m->providerLabel().' refused the request: '.self::brief($r->body()));
        }

        $j = $r->json();
        $text = collect($j['candidates'][0]['content']['parts'] ?? [])->pluck('text')->filter()->implode('');
        if (! $text) {
            throw new Failure('The model answered with nothing usable.');
        }

        return ['text' => $text,
            'tokens_in' => (int) ($j['usageMetadata']['promptTokenCount'] ?? 0),
            'tokens_out' => (int) ($j['usageMetadata']['candidatesTokenCount'] ?? 0)];
    }

    /** Poll a Replicate prediction until it finishes. */
    private static function awaitReplicate(string $key, array $prediction, int $maxSeconds = 300): mixed
    {
        $url = $prediction['urls']['get'] ?? null;
        $status = $prediction['status'] ?? 'starting';
        $output = $prediction['output'] ?? null;
        $deadline = now()->addSeconds($maxSeconds);

        while (in_array($status, ['starting', 'processing'], true) && now()->lt($deadline)) {
            sleep(3);
            $j = Http::withToken($key)->timeout(30)->get($url)->throw()->json();
            $status = $j['status'] ?? 'failed';
            $output = $j['output'] ?? $output;
            if ($status === 'failed' || isset($j['error'])) {
                throw new Failure('The provider job failed: '.self::brief((string) ($j['error'] ?? 'unknown')));
            }
        }

        if ($status !== 'succeeded') {
            throw new Failure('The provider job did not finish in time.');
        }

        return $output;
    }

    /** One short line from a provider error body, safe to show. */
    private static function brief(string $body): string
    {
        $j = json_decode($body, true);
        $msg = $j['error']['message'] ?? ($j['error'] ?? ($j['message'] ?? $body));

        return mb_substr(is_string($msg) ? $msg : json_encode($msg), 0, 300);
    }

    /** "Connection test" for Admin: a tiny chat ping, returns null when fine. */
    public static function test(AiModel $m): ?string
    {
        try {
            if ($m->kind === 'chat') {
                self::chat($m, 'You are a test. Answer with exactly: OK', 'Say OK');

                return null;
            }

            return AiCredentials::has($m->provider) ? null : 'No API key saved for '.$m->providerLabel().'.';
        } catch (\Throwable $e) {
            Log::warning('AI test failed', ['model' => $m->model_id, 'error' => $e->getMessage()]);

            return $e->getMessage();
        }
    }
}

class Missing extends \RuntimeException
{
}

class Failure extends \RuntimeException
{
}
