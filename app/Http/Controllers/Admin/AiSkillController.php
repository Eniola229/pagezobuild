<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiSkill;
use App\Services\Ai\AiSkills;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin > AI Skills: see and edit what the AI is told to do. */
class AiSkillController extends Controller
{
    private const ROLES = ['site_builder', 'block_editor', 'catalog_importer', 'marketing_copy', 'flyer_generator', 'video_promo', 'storefront_assistant'];

    public function index()
    {
        $this->authorize('ai.manage');
        AiSkills::sync();

        return view('admin.ai.skills', [
            'skills' => AiSkill::orderByRaw('`key` is null')->orderBy('sort_order')->orderBy('id')->get(),
            'roles' => collect(self::ROLES)->mapWithKeys(fn ($r) => [$r => config('ai.roles.'.$r.'.label', $r)]),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('ai.manage');
        $data = $this->validated($request, true);

        $skill = AiSkill::create($data + ['is_active' => true, 'sort_order' => 100]);
        AuditLogger::log('ai.skill_added', null, [], ['name' => $skill->name]);

        return back()->with('status', 'Skill added.');
    }

    public function update(Request $request, AiSkill $skill)
    {
        $this->authorize('ai.manage');
        $data = $this->validated($request, ! $skill->isBuiltIn());

        if (! $skill->isBuiltIn()) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $skill->update($data);
        AuditLogger::log('ai.skill_updated', null, [], ['name' => $skill->name]);

        return back()->with('status', $skill->name.' saved.');
    }

    public function reset(AiSkill $skill)
    {
        $this->authorize('ai.manage');
        abort_unless($skill->isBuiltIn() && config('ai_skills.'.$skill->key), 404);

        $skill->update(['instructions' => config('ai_skills.'.$skill->key.'.instructions')]);
        AuditLogger::log('ai.skill_reset', null, [], ['name' => $skill->name]);

        return back()->with('status', $skill->name.' is back to the original text.');
    }

    public function destroy(AiSkill $skill)
    {
        $this->authorize('ai.manage');
        abort_if($skill->isBuiltIn(), 403);

        $skill->delete();
        AuditLogger::log('ai.skill_deleted', null, [], ['name' => $skill->name]);

        return back()->with('status', 'Skill deleted.');
    }

    private function validated(Request $request, bool $custom): array
    {
        $rules = ['instructions' => ['required', 'string', 'max:20000']];

        if ($custom) {
            $rules += ['name' => ['required', 'string', 'max:120'], 'role' => ['required', Rule::in(self::ROLES)]];
        }

        return $request->validate($rules);
    }
}
