@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'AI Models')
@section('heading', 'AI Models')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="alert alert-info">
    <strong>How this works:</strong> save one API key per provider (Admin, AI Settings), add the models you want below,
    then assign a primary and a fallback model to each role. Every AI feature in the product calls its role here, so you
    can swap providers any time without touching code. Costs are your own estimates, used to charge AI credits fairly.
</div>

<h2 class="h5 mt-4">Roles (what each one does)</h2>
<div class="row g-3">
    @foreach ($roles as $role => $info)
        @php $a = $assignments->get($role); @endphp
        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h3 class="h6 mb-1">{{ $info['label'] }} <code class="small text-body-secondary">{{ $role }}</code></h3>
                            <p class="text-body-secondary small mb-2">{{ $info['what'] }}</p>
                        </div>
                        <span class="badge bg-light text-dark">{{ $info['kind'] }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.ai.roles.assign', $role) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-12 col-md-5">
                            <label class="form-label small mb-1" for="primary-{{ $role }}">Primary model</label>
                            <select id="primary-{{ $role }}" class="form-select form-select-sm" name="primary">
                                <option value="">- none -</option>
                                @foreach ($models as $m)
                                    <option value="{{ $m->id }}" @selected(optional($a)->primary_model_id === $m->id)>{{ $m->label }} ({{ $m->providerLabel() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label small mb-1" for="fallback-{{ $role }}">Fallback model</label>
                            <select id="fallback-{{ $role }}" class="form-select form-select-sm" name="fallback">
                                <option value="">- none -</option>
                                @foreach ($models as $m)
                                    <option value="{{ $m->id }}" @selected(optional($a)->fallback_model_id === $m->id)>{{ $m->label }} ({{ $m->providerLabel() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">Save</button></div>
                    </form>
                    <div class="form-text small">Plan feature: <code>{{ $info['feature'] }}</code>, counted against <code>{{ $info['limit'] }}</code>. Turn the feature on or off per plan in the Feature Manager.</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<h2 class="h5 mt-4">Models on this platform</h2>
<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Label</th><th>Provider</th><th>Model id</th><th>Kind</th><th>Credits / call</th><th>Cost estimate</th><th>On?</th><th></th></tr></thead>
            <tbody>
            @forelse ($models as $m)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('admin.ai.models.update', $m) }}" class="d-flex gap-1">
                            @csrf @method('PUT')
                            <input class="form-control form-control-sm" type="text" name="label" value="{{ $m->label }}" style="max-width:180px">
                            <input type="hidden" name="model_id" value="{{ $m->model_id }}">
                            <input type="hidden" name="provider" value="{{ $m->provider }}">
                            <input type="hidden" name="kind" value="{{ $m->kind }}">
                            <input type="hidden" name="credit_cost" value="{{ $m->credit_cost }}">
                            <input type="hidden" name="input_cost_micro_usd_per_1k" value="{{ $m->input_cost_micro_usd_per_1k }}">
                            <input type="hidden" name="output_cost_micro_usd_per_1k" value="{{ $m->output_cost_micro_usd_per_1k }}">
                            <input type="hidden" name="cost_micro_usd_per_call" value="{{ $m->cost_micro_usd_per_call }}">
                            <button class="btn btn-sm btn-outline-primary" type="submit" title="Save label">OK</button>
                        </form>
                    </td>
                    <td>{{ $m->providerLabel() }}</td>
                    <td><code>{{ $m->model_id }}</code></td>
                    <td><span class="badge bg-light text-dark">{{ $m->kind }}</span></td>
                    <td>{{ $m->credit_cost }}</td>
                    <td class="small">
                        @if ($m->kind === 'chat')
                            ${{ number_format($m->input_cost_micro_usd_per_1k / 1000000, 4) }} / 1k in,
                            ${{ number_format($m->output_cost_micro_usd_per_1k / 1000000, 4) }} / 1k out
                        @else
                            ${{ number_format($m->cost_micro_usd_per_call / 1000000, 3) }} / call
                        @endif
                    </td>
                    <td>{{ $m->is_active ? 'yes' : 'no' }}</td>
                    <td class="text-nowrap">
                        <form method="POST" action="{{ route('admin.ai.models.test', $m) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Test</button></form>
                        <form method="POST" action="{{ route('admin.ai.models.destroy', $m) }}" class="d-inline" onsubmit="return confirm('Remove this model?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-body-secondary">No models yet. Add one below (or run <code>php artisan db:seed --class=AiModelsSeeder</code> for the recommended cheap set).</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-3">
    <div class="card-body">
        <h2 class="h5">Add a model</h2>
        <form method="POST" action="{{ route('admin.ai.models.store') }}" class="row g-3">
            @csrf
            <div class="col-12 col-md-3"><x-field name="label" label="Your name for it" required placeholder="Gemini Flash (cheap)" /></div>
            <div class="col-12 col-md-2">
                <div class="mb-3"><label class="form-label" for="f-provider">Provider</label>
                    <select id="f-provider" class="form-select" name="provider">@foreach ($providers as $id => $p)<option value="{{ $id }}">{{ $p['label'] }}</option>@endforeach</select>
                </div>
            </div>
            <div class="col-12 col-md-3"><x-field name="model_id" label="Provider model id" required placeholder="gemini-2.0-flash" hint="Exactly as the provider names it" /></div>
            <div class="col-12 col-md-2">
                <div class="mb-3"><label class="form-label" for="f-kind">Kind</label>
                    <select id="f-kind" class="form-select" name="kind"><option value="chat">Text (chat)</option><option value="image">Images</option><option value="video">Video</option><option value="audio">Audio</option></select>
                </div>
            </div>
            <div class="col-12 col-md-2"><x-field name="credit_cost" label="Credits per call" type="number" value="1" required /></div>
            <div class="col-12 col-md-3"><x-field name="input_cost_micro_usd_per_1k" label="USD micro-cents per 1k input tokens" type="number" value="0" hint="chat only" /></div>
            <div class="col-12 col-md-3"><x-field name="output_cost_micro_usd_per_1k" label="USD micro-cents per 1k output tokens" type="number" value="0" hint="chat only" /></div>
            <div class="col-12 col-md-3"><x-field name="cost_micro_usd_per_call" label="USD micro-cents per call" type="number" value="0" hint="images, video, audio" /></div>
            <div class="col-12 col-md-3 d-flex align-items-end"><button class="btn btn-primary" type="submit">Add model</button></div>
        </form>
        <div class="form-text">Micro-cents: 1,000,000 = $1.00. Example: a model costing $0.075 per million input tokens is 75 micro-cents per 1k tokens.</div>
    </div>
</div>

<h2 class="h5 mt-4">Provider keys</h2>
<div class="card">
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead><tr><th>Provider</th><th>Key saved</th><th></th></tr></thead>
            <tbody>
            @foreach ($providerKeys as $id => $p)
                <tr>
                    <td>{{ $p['label'] }}</td>
                    <td><code>{{ $p['key'] ?: 'not saved' }}</code></td>
                    <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.ai.settings') }}">Manage in AI Settings</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
