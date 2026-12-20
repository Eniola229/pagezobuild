<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AiModel extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_custom' => 'boolean'];
    }

    /** Rough USD cost of a call, in micro-USD. Tokens are the owner's estimates per call. */
    public function estimateMicroUsd(int $tokensIn, int $tokensOut): int
    {
        return (int) round($this->cost_micro_usd_per_call + $tokensIn * $this->input_cost_micro_usd_per_1k / 1000 + $tokensOut * $this->output_cost_micro_usd_per_1k / 1000);
    }

    public function providerLabel(): string
    {
        return config('ai.providers.'.$this->provider.'.label', $this->provider);
    }
}
