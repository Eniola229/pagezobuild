@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', $coupon->exists ? 'Edit coupon '.$coupon->code : 'New coupon')
@section('content')
<form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" novalidate>@csrf @if($coupon->exists) @method('PUT') @endif
<div class="row"><div class="col-lg-6"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Coupon</h2></div><div class="card-body">
  <x-field name="code" label="Code people type" :value="$coupon->code" required />
  <x-field name="name" label="Name (for you)" :value="$coupon->name" required />
  @php $kind = old('kind', $coupon->amount_off_cents !== null ? 'fixed' : 'percent'); @endphp
  <div class="mb-3"><label class="form-label" for="kind">Type of discount</label><select class="form-select" id="kind" name="kind"><option value="percent" @selected($kind==='percent')>Percentage</option><option value="fixed" @selected($kind==='fixed')>Fixed amount in USD</option></select></div>
  <x-field name="percent_off" label="Percentage off" type="number" :value="$coupon->percent_off" />
  <x-field name="amount_off" label="Amount off (USD)" type="number" step="0.01" :value="$coupon->amount_off_cents !== null ? number_format($coupon->amount_off_cents/100, 2, '.', '') : null" />
  <div class="mb-3"><label class="form-label" for="duration">How long it lasts</label><select class="form-select" id="duration" name="duration">@foreach (['once'=>'First payment only','repeating'=>'A number of payments','forever'=>'Every payment'] as $v=>$l)<option value="{{ $v }}" @selected(old('duration',$coupon->duration)===$v)>{{ $l }}</option>@endforeach</select></div>
  <x-field name="duration_cycles" label="Number of payments (only for 'A number of payments')" type="number" :value="$coupon->duration_cycles" />
 </div></div></div>
 <div class="col-lg-6"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Rules</h2></div><div class="card-body">
  <x-field name="starts_at" label="Starts (optional)" type="date" :value="$coupon->starts_at?->format('Y-m-d')" />
  <x-field name="ends_at" label="Ends (optional)" type="date" :value="$coupon->ends_at?->format('Y-m-d')" />
  <x-field name="max_redemptions" label="Most times it can be used (optional)" type="number" :value="$coupon->max_redemptions" />
  <div class="mb-3"><label class="form-label">Only these plans (none ticked = all paid plans)</label>
   @foreach ($plans as $p)<div class="form-check"><input class="form-check-input" type="checkbox" id="pl-{{ $p->id }}" name="plan_ids[]" value="{{ $p->id }}" @checked(in_array($p->id, old('plan_ids', $coupon->plan_ids ?? [])))><label class="form-check-label" for="pl-{{ $p->id }}">{{ $p->name }}</label></div>@endforeach</div>
  <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="stackable" name="stackable" value="1" @checked(old('stackable', $coupon->stackable))><label class="form-check-label" for="stackable">Can be combined with the yearly discount</label></div>
  <div class="form-check"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))><label class="form-check-label" for="is_active">Switched on</label></div>
 </div></div></div></div>
<div class="card"><div class="card-header"><h2 class="h5 mb-0">Bachs products for the discounted price</h2></div><div class="card-body">
 <div class="alert alert-info">Bachs cannot discount a subscription at checkout. So for each plan and period this code should work on, create a <strong>recurring product in Bachs at the discounted price shown</strong> and paste its id. We switch the customer back to the normal price after the discount ends. Leave a row empty if the code should not work there.</div>
 @forelse ($plans as $p)
  @foreach (['month' => 'Monthly', 'year' => 'Yearly'] as $iv => $ivLabel)
   @php $price = $p->priceCents($iv); $disc = $coupon->percent_off || $coupon->amount_off_cents ? $coupon->discountedCents($price) : null; $row = $prices[$p->id.'|'.$iv] ?? null; @endphp
   <div class="row g-2 align-items-end mb-3"><div class="col-md-4"><strong>{{ $p->name }}, {{ $ivLabel }}</strong><div class="small text-body-secondary">Normal {{ \App\Support\Money::usd($price) }}{{ $disc !== null ? ', create it at '.\App\Support\Money::usd($disc) : '' }}</div></div>
    <div class="col-md-4"><input class="form-control" name="prod[{{ $p->id }}][{{ $iv }}]" value="{{ old('prod.'.$p->id.'.'.$iv, $row?->bachs_product_id) }}" placeholder="prod_ (no trial)" aria-label="Product, no trial"></div>
    <div class="col-md-4"><input class="form-control" name="prod[{{ $p->id }}][{{ $iv }}_trial]" value="{{ old('prod.'.$p->id.'.'.$iv.'_trial', $row?->bachs_trial_product_id) }}" placeholder="prod_ (with trial)" aria-label="Product, with trial"></div></div>
  @endforeach
 @empty<p class="mb-0">Create a paid plan first.</p>@endforelse
</div></div>
<button class="btn btn-primary" type="submit">Save coupon</button> <a class="btn btn-outline-secondary" href="{{ route('admin.coupons.index') }}">Back</a>
</form>
@if ($coupon->exists)<form class="mt-3" method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete or switch off this coupon?')">@csrf @method('DELETE')<button class="btn btn-outline-danger" type="submit">Delete coupon</button></form>@endif
@endsection
