<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\AiRoleAssignment;
use App\Services\Ai\AiCredentials;
use App\Services\Ai\AiManager;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin > AI Models: plug in any provider model, assign one primary and one
 * fallback per role (site_builder, block_editor, ...), set credit costs, test
 * the connection. Provider API keys live separately in AI Settings.
 */
class AiModelController extends Controller
{
    public function index()
    {
        $this->authorize('ai.manage');

        $models = AiModel::orderBy('kind')->orderBy('provider')->orderBy('label')->get();
        $assignments = AiRoleAssignment::query()->get()->keyBy('role');
        $keyed = collect(config('ai.providers'))->map(fn ($p, $provider) => ['label' => $p['label'], 'key' => AiCredentials::mask($provider), 'docs' => $p['docs_url'], 'kind' => $p['kind']]);

        return view('admin.ai.models', [
            'roles' => config('ai.roles'),
            'providers' => config('ai.providers'),
            'providerKeys' => $keyed,
            'models' => $models,
            'assignments' => $assignments,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('ai.manage');

        $data = $this->validated($request);
        $model = AiModel::create($data + ['is_custom' => true, 'is_active' => true]);

        AuditLogger::log('ai.model_added', $model, [], ['provider' => $model->provider, 'model_id' => $model->model_id, 'kind' => $model->kind]);

        return back()->with('status', 'Model added. Assign it to a role below so features start using it.');
    }

    public function update(Request $request, AiModel $model)
    {
        $this->authorize('ai.manage');

        $before = $model->only(['label', 'model_id', 'credit_cost', 'is_active', 'input_cost_micro_usd_per_1k', 'output_cost_micro_usd_per_1k', 'cost_micro_usd_per_call']);
        $model->update($this->validated($request, $model->id) + ['is_custom' => $model->is_custom]);

        AuditLogger::log('ai.model_updated', $model, $before, $model->only(['label', 'model_id', 'credit_cost', 'is_active']));

        return back()->with('status', 'Model saved.');
    }

    public function destroy(Request $request, AiModel $model)
    {
        $this->authorize('ai.manage');

        AiRoleAssignment::where('primary_model_id', $model->id)->update(['primary_model_id' => null]);
        AiRoleAssignment::where('fallback_model_id', $model->id)->update(['fallback_model_id' => null]);
        $model->delete();

        AuditLogger::log('ai.model_deleted', null, [], ['label' => $model->label]);

        return back()->with('status', 'Model removed. Roles that used it now fall back to nothing.');
    }

    /** Assign a primary and fallback model to a role. */
    public function assignRole(Request $request, string $role)
    {
        $this->authorize('ai.manage');

        abort_unless(isset(config('ai.roles')[$role]), 404);

        $data = $request->validate([
            'primary' => ['nullable', Rule::exists('ai_models', 'id')],
            'fallback' => ['nullable', Rule::exists('ai_models', 'id'), 'different:primary'],
        ]);

        $before = AiRoleAssignment::find($role)?->only(['primary_model_id', 'fallback_model_id']) ?? [];
        AiRoleAssignment::updateOrCreate(['role' => $role], [
            'primary_model_id' => $data['primary'] ?? null, 'fallback_model_id' => $data['fallback'] ?? null,
        ]);

        AuditLogger::log('ai.role_assigned', null, $before, $data + ['role' => $role]);

        return back()->with('status', 'Saved. "'.$role.'" now uses that model.');
    }

    /** Small real call through the provider to prove the key and model id work. */
    public function test(Request $request, AiModel $model)
    {
        $this->authorize('ai.manage');

        if ($error = AiManager::test($model)) {
            return back()->with('error', 'Test failed: '.$error);
        }

        return back()->with('status', 'Connection OK: '.$model->label.' answered.');
    }

    private function validated(Request $request, ?string $ignoreId = null): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'provider' => ['required', Rule::in(array_keys(config('ai.providers')))],
            'model_id' => ['required', 'string', 'max:120'],
            'kind' => ['required', 'in:chat,image,video,audio'],
            'input_cost_micro_usd_per_1k' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'output_cost_micro_usd_per_1k' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'cost_micro_usd_per_call' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'credit_cost' => ['required', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['boolean'],
        ]);

        return [
            'label' => $data['label'], 'provider' => $data['provider'], 'model_id' => $data['model_id'], 'kind' => $data['kind'],
            'input_cost_micro_usd_per_1k' => $data['input_cost_micro_usd_per_1k'] ?? 0,
            'output_cost_micro_usd_per_1k' => $data['output_cost_micro_usd_per_1k'] ?? 0,
            'cost_micro_usd_per_call' => $data['cost_micro_usd_per_call'] ?? 0,
            'credit_cost' => $data['credit_cost'], 'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }
}
