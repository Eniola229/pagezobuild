@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'AI Settings')
@section('heading', 'AI Settings')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<form method="POST" action="{{ route('admin.ai.settings.update') }}">
    @csrf
    @method('PUT')

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5">Provider API keys</h2>
            <p class="text-body-secondary small">Keys are encrypted before they touch the database and are never shown again in full. Leave a field empty to keep the saved key. Paste nothing and tick Remove to delete one.</p>
            <div class="row g-3">
                @foreach ($providers as $p)
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="key-{{ $p['id'] }}">{{ $p['label'] }}</label>
                        <div class="input-group">
                            <input id="key-{{ $p['id'] }}" class="form-control" type="password" name="keys[{{ $p['id'] }}]" autocomplete="new-password" placeholder="{{ $p['masked'] ?: 'not saved yet' }}">
                            <span class="input-group-text"><input class="form-check-input mt-0" type="checkbox" name="clear[]" value="{{ $p['id'] }}" title="Remove the saved key" aria-label="Remove the saved key"></span>
                        </div>
                        <div class="form-text">Get a key: <a href="{{ $p['docs_url'] }}" target="_blank" rel="noopener">{{ $p['docs_url'] }}</a></div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5">Safety switches</h2>
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <div class="form-check form-switch mt-1">
                        <input class="form-check-input" type="checkbox" name="kill_switch" value="1" id="f-kill" @checked($killSwitch)>
                        <label class="form-check-label" for="f-kill"><strong>Global AI kill switch</strong></label>
                        <div class="form-text">When on, every AI feature refuses to run (customers see a friendly message). Credits are not charged.</div>
                    </div>
                </div>
                <div class="col-12 col-md-4"><x-field name="daily_usd_cap" label="Daily spend cap (USD)" type="number" step="0.01" :value="$dailyCap" hint="0 = no cap. Blocks new calls when the estimated spend would pass it." /></div>
                <div class="col-12 col-md-4"><x-field name="monthly_usd_cap" label="Monthly spend cap (USD)" type="number" step="0.01" :value="$monthlyCap" hint="0 = no cap." /></div>
            </div>
        </div>
    </div>

    <button class="btn btn-primary" type="submit">Save AI settings</button>
</form>
@endsection
