<?php

namespace Database\Seeders;

use App\Models\AiModel;
use App\Models\AiRoleAssignment;
use App\Support\Ids;
use Illuminate\Database\Seeder;

/**
 * Seeds the recommended cheap-but-good models for every AI role, so the owner
 * only has to paste API keys in Admin > AI Settings and everything works.
 * Nothing here overwrites what the owner changed later: existing models and
 * assignments are left exactly as they are.
 *
 * Why these: all are inexpensive per call, well-tested for the job, and each
 * role also gets a fallback on a different provider. Prices change often, so
 * the cost fields are the owner's own estimates and can be edited in the panel.
 */
class AiModelsSeeder extends Seeder
{
    public function run(): void
    {
        // [key, label, provider, model_id, kind, in_micro/1k, out_micro/1k, per_call_micro, credits]
        $models = [
            // Text: cheap and dependable. DeepSeek is the lowest-cost strong reasoner; Gemini Flash is the fastest cheap all-rounder (and reads photos); gpt-4o-mini is the safe middle.
            ['deepseek-chat',      'DeepSeek Chat (cheap, strong)',      'deepseek',   'deepseek-chat',              'chat', 270, 1100, 0,     1],
            ['gemini-flash',       'Gemini Flash (cheap, fast, vision)', 'google',     'gemini-2.0-flash',           'chat', 100, 400,  0,     1],
            ['gpt-4o-mini',        'GPT-4o-mini (reliable default)',     'openai',     'gpt-4o-mini',                'chat', 150, 600,  0,     1],
            ['groq-llama-70b',     'Llama 3.3 70B on Groq (fast)',       'groq',       'llama-3.3-70b-versatile',    'chat', 590, 790,  0,     1],
            // Flyers: FLUX Schnell on Together is a few tenths of a cent per picture; gpt-image-1 as the pricier quality fallback.
            ['flux-schnell',       'FLUX Schnell (cheap flyer image)',   'together',   'black-forest-labs/FLUX.1-schnell', 'image', 0, 0, 3000,  1],
            ['gpt-image-1',        'GPT Image 1 (quality fallback)',     'openai',     'gpt-image-1',                'image', 0, 0, 40000, 4],
            // Promo videos: Kling standard is the cheapest decent text-to-video; Hailuo as the second option.
            ['kling-standard',     'Kling 1.6 Standard (promo video)',   'replicate',  'kwaivgi/kling-v1.6-standard','video', 0, 0, 250000, 5],
            ['hailuo-video',       'Hailuo/MiniMax video (fallback)',    'replicate',  'minimax/video-01',           'video', 0, 0, 180000, 4],
            // Voiceover: OpenAI TTS mini is about a cent a minute.
            ['openai-tts',         'OpenAI speech (cheap voiceover)',    'openai',     'gpt-4o-mini-tts',            'audio', 0, 0, 15000, 1],
            ['elevenlabs-flash',   'ElevenLabs Flash (voiceover alt)',   'elevenlabs', 'eleven_flash_v2_5',          'audio', 0, 0, 30000, 2],
        ];

        $ids = [];
        foreach ($models as [$key, $label, $provider, $modelId, $kind, $in, $out, $perCall, $credits]) {
            $m = AiModel::firstOrCreate(
                ['provider' => $provider, 'model_id' => $modelId],
                [
                    'id' => Ids::for('aimodel:'.$key), 'label' => $label, 'kind' => $kind,
                    'input_cost_micro_usd_per_1k' => $in, 'output_cost_micro_usd_per_1k' => $out,
                    'cost_micro_usd_per_call' => $perCall, 'credit_cost' => $credits,
                    'is_active' => true, 'is_custom' => false,
                ]
            );
            $ids[$key] = $m->id;
        }

        // Role -> [primary, fallback]. Only set when the role has no assignment yet.
        $roles = [
            'site_builder'         => ['deepseek-chat',    'gpt-4o-mini'],
            'block_editor'         => ['gemini-flash',     'gpt-4o-mini'],
            'catalog_importer'     => ['gemini-flash',     'gpt-4o-mini'],
            'marketing_copy'       => ['gpt-4o-mini',      'gemini-flash'],
            'flyer_generator'      => ['flux-schnell',     'gpt-image-1'],
            'video_promo'          => ['kling-standard',   'hailuo-video'],
            'storefront_assistant' => ['gpt-4o-mini',      'gemini-flash'],
            'voiceover'            => ['openai-tts',       'elevenlabs-flash'],
        ];

        foreach ($roles as $role => [$primary, $fallback]) {
            AiRoleAssignment::firstOrCreate(
                ['role' => $role],
                [
                    'primary_model_id' => $ids[$primary] ?? null,
                    'fallback_model_id' => $ids[$fallback] ?? null,
                ]
            );
        }
    }
}
