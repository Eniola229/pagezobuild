<?php

namespace Database\Seeders;

use App\Models\AiModel;
use App\Models\AiRoleAssignment;
use App\Models\AiSkill;
use App\Models\Feature;
use App\Models\Plan;
use App\Services\Ai\AiSkills;
use App\Support\Ids;
use Illuminate\Database\Seeder;

/**
 * Run this ONE seeder only:  php artisan db:seed --class=DemoRecorderSeeder
 * It only adds what is missing. Your plans, prices, ticks, models and edited skills stay as they are.
 */
class DemoRecorderSeeder extends Seeder
{
    private const OLD_VIDEO_SKILL = 'You write 5-second video scripts for ads. Answer with one short scene description (2 sentences max, camera movement plus what is shown). No emojis, no captions text.';

    public function run(): void
    {
        // 1. The two features you can switch on per plan.
        $ids = [];
        foreach (['demo_recorder', 'demo_ai_editor'] as $key) {
            [$name, $description] = config('billing.features.'.$key);
            $ids[$key] = Feature::firstOrCreate(['key' => $key], ['id' => Ids::for('feature:'.$key), 'name' => $name, 'description' => $description, 'status' => 'active'])->id;
        }

        // 2. Existing plans only get the two new limit boxes (set to 0) if they do not have them.
        foreach (Plan::all() as $plan) {
            $limits = ($plan->limits ?? []) + ['demo_videos_month' => 0, 'demo_ai_edits_month' => 0];
            if ($limits !== ($plan->limits ?? [])) {
                $plan->forceFill(['limits' => $limits])->save();
            }
        }

        // 3. A stand-alone plan, created HIDDEN. Edit the price, add Bachs product ids, then make it active.
        $plan = Plan::withTrashed()->firstOrCreate(['slug' => 'demo-recorder'], [
            'id' => Ids::for('plan:demo-recorder'), 'name' => 'Demo Studio', 'badge' => null,
            'description' => 'Record or upload demo videos and let AI edit them.', 'sort_order' => 4,
            'is_active' => false, 'is_free' => false, 'monthly_price_cents' => 900, 'yearly_discount_percent' => 20, 'trial_days' => 0,
            'limits' => ['storage_mb' => 5120, 'max_file_mb' => 200, 'demo_videos_month' => 20, 'demo_ai_edits_month' => 20],
        ]);
        if ($plan->wasRecentlyCreated) {
            $plan->features()->sync([$ids['demo_recorder'] => ['enabled' => true], $ids['demo_ai_editor'] => ['enabled' => true]]);
        }

        // 4. AI model for the editor (sees screenshots and hears audio). Cost figures are estimates.
        $gemini = AiModel::firstOrCreate(['provider' => 'google', 'model_id' => 'gemini-3.5-flash-lite'], [
            'id' => Ids::for('aimodel:gemini-35-flash-lite'), 'label' => 'Gemini 3.5 Flash-Lite (demo editor)', 'kind' => 'chat',
            'input_cost_micro_usd_per_1k' => 300, 'output_cost_micro_usd_per_1k' => 2500, 'cost_micro_usd_per_call' => 0,
            'credit_cost' => 1, 'is_active' => true, 'is_custom' => false,
        ]);
        AiRoleAssignment::firstOrCreate(['role' => 'demo_editor'], [
            'primary_model_id' => $gemini->id,
            'fallback_model_id' => AiModel::where('provider', 'openai')->where('model_id', 'gpt-4o-mini')->value('id'),
        ]);

        // 5. Skills: add the demo editor; upgrade the video script only if you never edited it.
        AiSkills::sync();
        $video = AiSkill::where('key', 'video_script')->first();
        if ($video && trim($video->instructions) === self::OLD_VIDEO_SKILL) {
            $video->forceFill(['instructions' => config('ai_skills.video_script.instructions')])->save();
        }

        \App\Support\Feature::flush();
    }
}
