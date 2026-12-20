@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', $plan->exists ? 'Edit plan: '.$plan->name : 'New plan')
@section('content')
@php $ro = ! auth('admin')->user()->can('plans.edit'); @endphp
<form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" novalidate>@csrf @if($plan->exists) @method('PUT') @endif
<fieldset @disabled($ro)>
<div class="row">
 <div class="col-lg-6"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Plan</h2></div><div class="card-body">
  <x-field name="name" label="Name" :value="$plan->name" required />
  <x-field name="slug" label="Short name for links (optional)" :value="$plan->slug" hint="Letters, numbers and dashes. Made from the name if left empty." />
  <x-field name="badge" label="Badge (optional)" :value="$plan->badge" hint="For example: Most popular" />
  <x-field name="description" label="One-line description" :value="$plan->description" />
  <x-field name="sort_order" label="Order on the pricing page" type="number" :value="$plan->sort_order" required />
  <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $plan->is_active))><label class="form-check-label" for="is_active">Shown and available</label></div>
  <div class="form-check"><input class="form-check-input" type="checkbox" id="is_free" name="is_free" value="1" @checked(old('is_free', $plan->is_free))><label class="form-check-label" for="is_free">This is the Free plan (nobody pays for it)</label></div>
 </div></div>
 <div class="card"><div class="card-header"><h2 class="h5 mb-0">Price (USD)</h2></div><div class="card-body">
  <x-field name="monthly_price" label="Monthly price in US dollars" type="number" step="0.01" :value="number_format($plan->monthly_price_cents / 100, 2, '.', '')" required />
  <x-field name="yearly_discount_percent" label="Yearly discount (%)" type="number" :value="$plan->yearly_discount_percent" required />
  <x-field name="yearly_price" label="Yearly price override (optional)" type="number" step="0.01" :value="$plan->yearly_price_cents !== null ? number_format($plan->yearly_price_cents / 100, 2, '.', '') : null" hint="Leave empty to use 12 months minus the discount." />
  <x-field name="trial_days" label="Free trial (days, 0 for none)" type="number" :value="$plan->trial_days" required />
  @if ($plan->exists && ! $plan->is_free)<div class="alert alert-info mb-0">Yearly price now: <strong>{{ \App\Support\Money::usd($plan->yearlyCents()) }}</strong> (full price {{ \App\Support\Money::usd($plan->yearlyFullCents()) }}). Customers see their own currency as an estimate and are charged in USD. A price change only applies to new subscribers.</div>@endif
 </div></div></div>
 <div class="col-lg-6"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Limits</h2></div><div class="card-body">
  @foreach (config('billing.limits') as $key => [$label, $unit])
    <div class="mb-3"><label class="form-label" for="l-{{ $key }}">{{ $label }} {{ $unit ? '('.$unit.')' : '' }}</label>
    <input class="form-control" type="number" min="0" id="l-{{ $key }}" name="limits[{{ $key }}]" value="{{ old('limits.'.$key, $plan->limit($key)) }}"></div>
  @endforeach
 </div></div>
 <div class="card"><div class="card-header"><h2 class="h5 mb-0">Features on this plan</h2></div><div class="card-body">
  @foreach ($features as $f)
    <div class="form-check mb-1"><input class="form-check-input" type="checkbox" id="f-{{ $f->id }}" name="features[]" value="{{ $f->id }}" @checked(in_array($f->id, old('features', $on)))><label class="form-check-label" for="f-{{ $f->id }}">{{ $f->name }}</label></div>
  @endforeach
 </div></div></div>
</div>
@if (! $plan->is_free)
<div class="card"><div class="card-header"><h2 class="h5 mb-0">Bachs products</h2></div><div class="card-body">
  <p class="text-body-secondary">In Bachs, create one <strong>recurring product</strong> for each line below, priced in USD exactly as shown, then paste its id (it starts with <code>prod_</code>). Trial products are the same product with a {{ $plan->trial_days ?: 'N' }}-day trial; they are used once per customer.</p>
  @php $m = number_format($plan->monthlyCents()/100, 2); $y = number_format($plan->yearlyCents()/100, 2); @endphp
  <div class="row">
    <div class="col-md-6"><x-field name="bachs_monthly_product_id" label="Monthly, no trial (${{ $m }} every month)" :value="$plan->bachs_monthly_product_id" /></div>
    <div class="col-md-6"><x-field name="bachs_monthly_trial_product_id" label="Monthly, with trial" :value="$plan->bachs_monthly_trial_product_id" /></div>
    <div class="col-md-6"><x-field name="bachs_yearly_product_id" label="Yearly, no trial (${{ $y }} every year)" :value="$plan->bachs_yearly_product_id" /></div>
    <div class="col-md-6"><x-field name="bachs_yearly_trial_product_id" label="Yearly, with trial" :value="$plan->bachs_yearly_trial_product_id" /></div>
  </div>
</div></div>
@endif
</fieldset>
@unless($ro)<button class="btn btn-primary" type="submit">Save plan</button>@endunless
<a class="btn btn-outline-secondary" href="{{ route('admin.plans.index') }}">Back</a>
</form>
@if ($plan->exists)@can('plans.edit')
<form class="mt-3" method="POST" action="{{ route('admin.plans.destroy', $plan) }}" onsubmit="return confirm('Delete the plan {{ e($plan->name) }}?')">@csrf @method('DELETE')<button class="btn btn-outline-danger" type="submit">Delete plan</button></form>
@endcan @endif
@endsection
