<?php

namespace Database\Seeders;

use App\Models\Feature;
use App\Models\Plan;
use App\Support\Ids;
use Illuminate\Database\Seeder;

/**
 * Adds features and the three starting plans if they are missing, and (new in
 * Batch A) registers newly released features and limits on plans that already
 * exist — without ever touching what you have already edited:
 *  - brand-new feature keys are added to plans using the default map below;
 *  - brand-new limit keys are added to plans.limits with their default value;
 *  - anything you already ticked, unticked or set stays exactly as it is.
 */
class FeaturesAndPlansSeeder extends Seeder
{
    /** Feature keys enabled by default on paid plans when a new feature ships. */
    private const NEW_FEATURES_BY_PLAN = [
        // Batch A features on by default (Starter gets the simple ones, Pro gets everything):
        'starter' => ['link_in_bio', 'custom_tracking_code', 'whatsapp_checkout', 'booking_deposits', 'smart_invoices'],
        'pro' => ['link_in_bio', 'custom_tracking_code', 'whatsapp_checkout', 'booking_deposits', 'smart_invoices',
            'catalog_importer', 'sales_funnels', 'protected_delivery', 'ai_video_creator', 'ai_flyer_generator',
            'ai_copywriter', 'storefront_ai_chat'],
    ];

    /** Default values for limit keys a plan does not have yet. */
    private const DEFAULT_LIMITS = [
        'promo_videos_month' => 0,
        'flyers_month' => 0,
        'storefront_chat_messages_month' => 0,
    ];

    public function run(): void
    {
        $ids = [];
        foreach (config('billing.features') as $key => [$name, $description]) {
            $f = Feature::firstOrCreate(['key' => $key], ['id' => Ids::for('feature:'.$key), 'name' => $name, 'description' => $description, 'status' => 'active']);
            $ids[$key] = $f->id;
        }

        foreach ((require resource_path('content/plans.php')) as $def) {
            $plan = Plan::firstOrCreate(['slug' => $def['slug']], [
                'id' => Ids::for('plan:'.$def['slug']), 'name' => $def['name'], 'badge' => $def['badge'], 'description' => $def['description'],
                'sort_order' => $def['sort_order'], 'is_active' => true, 'is_free' => $def['is_free'], 'monthly_price_cents' => $def['monthly_price_cents'],
                'yearly_discount_percent' => 20, 'trial_days' => $def['trial_days'], 'limits' => $def['limits'],
            ]);

            if ($plan->wasRecentlyCreated) {
                $sync = [];
                foreach ($ids as $key => $id) {
                    $sync[$id] = ['enabled' => in_array($key, $def['features'], true)];
                }
                $plan->features()->sync($sync);
            } else {
                // Existing plan: register only the brand-new keys, keep the owner's choices.
                $existing = $plan->features()->pluck('features.key')->all();
                $add = array_diff(self::NEW_FEATURES_BY_PLAN[$def['slug']] ?? [], $existing);
                foreach ($add as $key) {
                    if (isset($ids[$key])) {
                        $plan->features()->syncWithoutDetaching([$ids[$key] => ['enabled' => true]]);
                    }
                }
            }

            // Merge any limit keys this plan does not know yet (never overwrite).
            $limits = $plan->limits ?? [];
            foreach (self::DEFAULT_LIMITS as $key => $value) {
                if (! array_key_exists($key, $limits)) {
                    $limits[$key] = $value;
                }
            }
            if ($limits !== ($plan->limits ?? [])) {
                $plan->forceFill(['limits' => $limits])->save();
            }
        }
    }
}
