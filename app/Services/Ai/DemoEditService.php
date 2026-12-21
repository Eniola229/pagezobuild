<?php

namespace App\Services\Ai;

use App\Models\User;

/** Asks the AI how to edit a demo video. The browser does the actual cutting, zooming and captions. */
class DemoEditService
{
    /**
     * @param  array<int, array{t: float, data: string}>  $frames  base64 JPEG screenshots
     * @param  ?string  $audio  base64 WAV
     */
    public function plan(User $user, array $frames, ?string $audio, float $duration, bool $captions, string $instruction): array
    {
        ['model' => $model] = AiManager::resolve('demo_editor');
        $usage = CreditLedger::reserve($user, 'demo_editor', max(1, $model->credit_cost),
            $model->estimateMicroUsd(12000, 2000), 'AI demo edit');

        try {
            $media = array_map(fn ($f) => ['mime' => 'image/jpeg', 'data' => $f['data']], $frames);
            $hears = $audio !== null && $model->provider === 'google';
            if ($hears) {
                $media[] = ['mime' => 'audio/wav', 'data' => $audio];
            }

            $prompt = 'Screenshot times in seconds, in order: '.implode(', ', array_column($frames, 't')).'.'
                .($hears ? ' The audio of the video is attached.' : ' No audio is available.')
                .($instruction !== '' ? "\nThe person asks: ".$instruction : '');

            $r = AiManager::chat($model, AiSkills::text('demo_editor', [
                'duration' => round($duration, 1), 'captions' => $captions ? 'yes' : 'no',
            ]), $prompt, $media);

            $json = json_decode(substr($r['text'], (int) strpos($r['text'], '{'), (int) strrpos($r['text'], '}') - (int) strpos($r['text'], '{') + 1), true);
            if (! is_array($json)) {
                throw new Failure('The AI answer could not be read. Please try again.');
            }
        } catch (\Throwable $e) {
            CreditLedger::refund($usage, $e->getMessage());

            throw $e;
        }

        CreditLedger::charge($usage, max(1, $model->credit_cost), $r['tokens_in'], $r['tokens_out'],
            $model->estimateMicroUsd($r['tokens_in'], $r['tokens_out']));

        return $this->clean($json, $duration, $captions);
    }

    /** Never trust the model: clamp every number to the video. */
    private function clean(array $p, float $d, bool $captions): array
    {
        $t = fn ($v) => round(max(0, min($d, (float) $v)), 2);
        $spans = fn ($list, int $max, callable $extra) => collect(is_array($list) ? $list : [])
            ->filter(fn ($x) => is_array($x) && $t($x['to'] ?? 0) > $t($x['from'] ?? 0))
            ->take($max)->map(fn ($x) => ['from' => $t($x['from']), 'to' => $t($x['to'])] + $extra($x))->values()->all();

        $start = $t($p['trim']['start'] ?? 0);
        $end = $t($p['trim']['end'] ?? $d);

        return [
            'trim' => $end > $start + 1 ? ['start' => $start, 'end' => $end] : ['start' => 0, 'end' => $d],
            'cuts' => $spans($p['cuts'] ?? [], 20, fn () => []),
            'zooms' => $spans($p['zooms'] ?? [], 15, fn ($x) => [
                'x' => max(0, min(1, (float) ($x['x'] ?? 0.5))), 'y' => max(0, min(1, (float) ($x['y'] ?? 0.5))),
                'scale' => max(1.2, min(2.2, (float) ($x['scale'] ?? 1.5))),
            ]),
            'captions' => $captions ? $spans($p['captions'] ?? [], 60, fn ($x) => ['text' => mb_substr(trim((string) ($x['text'] ?? '')), 0, 90)]) : [],
            'note' => mb_substr((string) ($p['note'] ?? ''), 0, 200),
        ];
    }
}
