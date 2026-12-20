<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feature as FeatureModel;
use App\Models\Plan;
use App\Services\AuditLogger;
use App\Services\Entitlements;
use App\Support\Feature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeatureController extends Controller
{
    public function index()
    {
        $this->authorize('features.manage');

        $plans = Plan::orderBy('sort_order')->get();
        $features = FeatureModel::orderBy('name')->get();
        $on = DB::table('plan_features')->where('enabled', true)->get()->groupBy('plan_id')->map(fn ($rows) => $rows->pluck('feature_id')->all());

        return view('admin.features.index', compact('plans', 'features', 'on'));
    }

    public function update(Request $request)
    {
        $this->authorize('features.manage');

        $request->validate([
            'matrix' => ['array'], 'matrix.*' => ['array'], 'matrix.*.*' => ['uuid'],
            'status' => ['array'], 'status.*' => ['in:active,paused,retired'],
            'message' => ['array'], 'message.*' => ['nullable', 'string', 'max:500'],
            'resume' => ['array'], 'resume.*' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($request) {
            foreach (Plan::all() as $plan) {
                $ticked = $request->input("matrix.{$plan->id}", []);
                $before = $plan->features()->wherePivot('enabled', true)->pluck('features.key')->sort()->values()->all();
                $sync = [];
                foreach (FeatureModel::pluck('id') as $id) {
                    $sync[$id] = ['enabled' => in_array($id, $ticked, true)];
                }
                $plan->features()->sync($sync);
                $after = $plan->features()->wherePivot('enabled', true)->pluck('features.key')->sort()->values()->all();
                if ($before !== $after) {
                    AuditLogger::log('feature.plan_matrix_changed', $plan, ['features' => $before], ['features' => $after]);
                }
            }

            foreach (FeatureModel::all() as $f) {
                $new = [
                    'status' => $request->input("status.{$f->id}", $f->status),
                    'pause_message' => $request->input("message.{$f->id}") ?: null,
                    'resume_at' => $request->input("resume.{$f->id}") ?: null,
                ];
                $before = $f->only(['status', 'pause_message']);
                $f->update($new);
                if ($before['status'] !== $new['status']) {
                    AuditLogger::log('feature.status_changed', $f, $before, ['status' => $new['status'], 'pause_message' => $new['pause_message']]);
                }
            }
        });

        Feature::flush();
        Entitlements::flush();

        return back()->with('status', 'Saved. Changes apply right away.');
    }
}
