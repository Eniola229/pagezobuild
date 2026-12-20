@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Billing')
@section('content')
@inject('rates', 'App\Services\ExchangeRates')
@inject('catalog', 'App\Services\Billing\BachsCatalog')
@php
  $cur = $rates->forUser($user);
  $fmt = fn (int $cents) => \App\Support\Money::usd($cents);
  $localPrice = fn (int $cents) => $cur === 'USD' ? null : $rates->format($cents, $cur);
  $showLimit = fn (string $unit, $value) => $unit === 'MB'
      ? ($value >= 1024 ? rtrim(rtrim(number_format($value / 1024, 1), '0'), '.').' GB' : $value.' MB')
      : number_format($value);
  $bestYearlySave = (int) $plans->where('is_free', false)->filter(fn ($p) => $p->hasYearlyDiscount())->max('yearly_discount_percent');
@endphp

@unless ($catalog->configured())
  <div class="alert alert-warning">Payments are not set up yet, so plans cannot be bought. Add <code>BACHS_SECRET_KEY</code> to the server settings.</div>
@endunless

<div class="row">
 <div class="col-lg-5"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Your plan</h2></div><div class="card-body">
  <div class="h4">{{ $plan?->name ?? 'No plan' }}</div>
  @if ($current)
    <p class="mb-1"><span class="badge {{ in_array($current->status, ['past_due','unpaid']) ? 'bg-danger-subtle text-danger-emphasis' : 'bg-success-subtle text-success-emphasis' }}">{{ $current->label() }}</span></p>
    @if ($current->source === 'bachs')
      <p class="mb-1">{{ $fmt($current->amount_cents) }} every {{ $current->interval === 'year' ? 'year' : 'month' }}
        @if ($l = $localPrice($current->amount_cents)) <span class="text-body-secondary">(about {{ $l }})</span>@endif</p>
      @if ($current->status === 'trialing' && $current->trial_ends_at)<p class="mb-1">Your free trial ends on <strong>{{ $current->trial_ends_at->format('j M Y') }}</strong>. We charge your card then unless you cancel.</p>
      @elseif ($current->cancel_at_period_end)<p class="mb-1">Ends on <strong>{{ \App\Support\Money::dateTime($current->current_period_end) }}</strong>. You keep everything until then.</p>
      @elseif ($current->next_billed_at)<p class="mb-1">Next payment: <strong>{{ $current->next_billed_at->format('j M Y') }}</strong></p>@endif
      @if ($current->status === 'past_due')<div class="alert alert-danger mt-2 mb-2">Your last payment failed. We will try again. Update your card to fix it now.</div>@endif
      <div class="d-flex flex-wrap gap-2 mt-3">
        @if ($user->bachs_customer_id)<a class="btn btn-outline-secondary" href="{{ route('app.billing.portal') }}">Update card</a>@endif
        @if (in_array($current->status, ['trialing','active']) && ! $current->cancel_at_period_end)
          <form method="POST" action="{{ route('app.billing.cancel') }}" onsubmit="var r=prompt('Cancel your subscription? You keep your plan until the period ends. Tell us why (optional):');if(r===null){return false}this.reason.value=r;return true">@csrf<input type="hidden" name="reason"><button class="btn btn-outline-danger" type="submit">Cancel subscription</button></form>
        @endif
      </div>
    @else<p class="text-body-secondary">This plan was given to your account{{ $current->admin_ends_at ? ' until '.$current->admin_ends_at->format('j M Y') : '' }}.</p>@endif
  @else<p class="text-body-secondary">You are on the Free plan.</p>@endif
 </div></div>
 <div class="card"><div class="card-header"><h2 class="h5 mb-0">What your plan includes</h2></div><div class="card-body">
  @foreach ($limits as [$label, $unit, $value])
    <div class="d-flex justify-content-between border-bottom py-1"><span>{{ $label }}</span>@if ($value > 0)<strong>{{ $showLimit($unit, $value) }}</strong>@else<span class="text-body-secondary">Not included</span>@endif</div>
  @endforeach
 </div></div></div>

 <div class="col-lg-7"><div class="card"><div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"><h2 class="h5 mb-0">{{ $live ? 'Change plan' : 'Choose a plan' }}</h2>
  <div class="d-flex flex-wrap align-items-center gap-2">
   <form method="POST" action="{{ route('app.billing.currency') }}" class="d-flex align-items-center gap-2">@csrf
    <input type="hidden" name="interval" value="{{ $interval }}">
    <label class="visually-hidden" for="display-currency">Show prices in</label>
    <select class="form-select form-select-sm" id="display-currency" name="currency" onchange="this.form.submit()">
     @foreach ($rates->options() as $code => $opt)
      <option value="{{ $code }}" @selected($code === $cur) @disabled(! $opt['available'])>{{ $code }} - {{ $opt['name'] }}</option>
     @endforeach
    </select>
    <noscript><button class="btn btn-sm btn-outline-secondary" type="submit">Show</button></noscript>
   </form>
   <div class="btn-group" role="group" aria-label="Billing period">
    <a class="btn btn-sm {{ $interval === 'month' ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('app.billing', ['interval' => 'month']) }}">Monthly</a>
    <a class="btn btn-sm {{ $interval === 'year' ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('app.billing', ['interval' => 'year']) }}">Yearly @if ($bestYearlySave > 0)<span class="badge bg-success-subtle text-success-emphasis ms-1">Save {{ $bestYearlySave }}%</span>@endif</a>
   </div>
  </div></div>
 <div class="card-body">
  <form method="POST" action="{{ route('app.billing.checkout') }}" id="checkout-form">@csrf
   <input type="hidden" name="interval" value="{{ $interval }}">
   @foreach ($plans->where('is_free', false) as $p)
    @php
      $price = $p->priceCents($interval);
      $sell = $catalog->sellable($p, $interval);
      $isCurrent = $plan && $plan->id === $p->id && $current && $current->source === 'bachs';
      $trial = $trialFor($p);
      $local = $localPrice($price);
      $planFeatures = $p->features()->wherePivot('enabled', true)->orderBy('name')->get();
    @endphp
    <div class="border rounded p-3 mb-3 {{ $p->badge ? 'border-primary' : '' }}">
     <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
      <div><span class="h5">{{ $p->name }}</span> @if($p->badge)<span class="badge bg-primary-subtle text-primary-emphasis">{{ $p->badge }}</span>@endif<div class="text-body-secondary">{{ $p->description }}</div></div>
      <div class="text-end">
       @if ($interval === 'year' && $p->hasYearlyDiscount())<span class="text-decoration-line-through text-body-secondary">{{ $fmt($p->yearlyFullCents()) }}</span> <span class="badge bg-success-subtle text-success-emphasis">Save {{ $p->yearly_discount_percent }}%</span><br>@endif
       <span class="h4">{{ $fmt($price) }}</span><span class="text-body-secondary"> / {{ $interval === 'year' ? 'year' : 'month' }}</span>
       @if ($local)<div class="small text-body-secondary">about {{ $local }}</div>@endif
      </div>
     </div>

     <details class="mt-3">
      <summary class="small fw-semibold" style="cursor:pointer">What is included in {{ $p->name }}</summary>
      <div class="mt-2">
       @foreach (config('billing.limits') as $key => [$label, $unit])
        @php $v = (int) $p->limit($key); @endphp
        <div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ $label }}</span>@if ($v > 0)<strong>{{ $showLimit($unit, $v) }}</strong>@else<span class="text-body-secondary">Not included</span>@endif</div>
       @endforeach
       @if ($planFeatures->isNotEmpty())
        <ul class="small mt-2 mb-0 ps-3">
         @foreach ($planFeatures as $f)<li>{{ $f->name }}</li>@endforeach
        </ul>
       @endif
       @if ($p->trial_days)<div class="small text-body-secondary mt-2">{{ $p->trial_days }}-day free trial for new customers.</div>@endif
      </div>
     </details>

     <div class="mt-3">
      @if ($isCurrent)<span class="badge bg-secondary">Your current plan</span>
      @elseif (! $sell)<span class="text-body-secondary small">{{ $catalog->configured() ? 'Not available for this billing period.' : 'Payments are not set up yet.' }}</span>
      @elseif ($live && $current)
        <button class="btn btn-outline-primary" type="submit" formaction="{{ route('app.billing.change') }}" name="plan_id" value="{{ $p->id }}" onclick="return confirm({{ \Illuminate\Support\Js::from('Change to '.$p->name.'? We settle the price difference now.') }})">Switch to {{ $p->name }}</button>
      @else
        <button class="btn btn-primary" type="submit" name="plan_id" value="{{ $p->id }}">{{ $trial ? 'Start '.$p->trial_days.'-day free trial' : 'Subscribe' }}</button>
        @if ($trial)<span class="small text-body-secondary ms-2">A card is needed. Cancel before it ends and you pay nothing.</span>@endif
      @endif
     </div>
    </div>
   @endforeach
   @unless ($live)
   <div class="row g-2 align-items-end"><div class="col-md-6"><label class="form-label" for="coupon">Discount code (optional)</label><input class="form-control" id="coupon" name="coupon" value="{{ old('coupon') }}" maxlength="40" autocomplete="off"></div></div>
   @endunless
  </form>
  <p class="small text-body-secondary mt-3 mb-0">You are charged in US dollars{{ $cur !== 'USD' ? '. The price in '.$cur.' is an estimate from the latest exchange rate, and your bank may use its own rate' : '' }}. Rates by <a href="{{ config('billing.exchange_rates.attribution_url') }}" target="_blank" rel="noopener">Exchange Rate API</a>.</p>
 </div></div></div>
</div>

<div class="card"><div class="card-header"><h2 class="h5 mb-0">Billing history</h2></div><div class="card-body">
 @forelse ($invoices as $i)
  @if ($loop->first)<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Receipt</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>@endif
  <tr><td>{{ $i->number ?? '-' }}</td><td>{{ ($i->paid_at ?? $i->created_at)->format('j M Y') }}</td><td>{{ $fmt($i->total_cents) }}{{ $i->refunded_cents ? ' (refunded '.$fmt($i->refunded_cents).')' : '' }}</td><td>{{ ucfirst($i->status) }}</td>
   <td class="text-end">@if ($i->number)<a class="btn btn-sm btn-outline-secondary" href="{{ route('app.billing.invoice', $i) }}">PDF</a>@endif</td></tr>
  @if ($loop->last)</tbody></table></div>@endif
 @empty<x-empty title="No payments yet" text="Your receipts appear here after your first payment." />@endforelse
</div></div>
@endsection