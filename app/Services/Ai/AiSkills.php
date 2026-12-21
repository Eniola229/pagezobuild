<?php

namespace App\Services\Ai;

use App\Models\AiSkill;

/** The instructions each AI feature follows, read from the database. */
class AiSkills
{
    /** Copy any missing built-in skill into the database. Never overwrites edits. */
    public static function sync(): void
    {
        $order = 0;
        foreach (config('ai_skills') as $key => $d) {
            AiSkill::firstOrCreate(['key' => $key], [
                'role' => $d['role'], 'name' => $d['name'], 'instructions' => $d['instructions'],
                'is_active' => true, 'sort_order' => ++$order,
            ]);
        }
    }

    /** Full system prompt for a built-in skill, plus any extra skills for its role. */
    public static function text(string $key, array $vars = []): string
    {
        $default = config('ai_skills.'.$key);

        try {
            $saved = AiSkill::where('key', $key)->value('instructions');
        } catch (\Throwable) {
            $saved = null; // table not created yet
        }

        $replace = [];
        foreach ($vars as $name => $value) {
            $replace['{{'.$name.'}}'] = (string) $value;
        }

        return self::withExtras($default['role'], strtr($saved ?: $default['instructions'], $replace));
    }

    /** Append the active admin-added skills for a role. */
    public static function withExtras(string $role, string $prompt): string
    {
        try {
            $extras = AiSkill::whereNull('key')->where('role', $role)->where('is_active', true)
                ->orderBy('sort_order')->orderBy('id')->get();
        } catch (\Throwable) {
            return $prompt;
        }

        foreach ($extras as $s) {
            $prompt .= "\n\nAdditional skill: ".$s->name."\n".$s->instructions;
        }

        return $prompt;
    }
}
