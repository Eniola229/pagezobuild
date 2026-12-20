@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Choose your plan')
@section('content')
@php
  $fmt = fn (int $cents) => \App\Support\Money::usd($cents);
  $localPrice = fn (int $cents) => $cur === 'USD' ? null : $rates->format($cents, $cur);
@endphp

<div class="text-center mb-4">
  <h1 class="h3">Welcome, {{ $user->name }}. Choose your plan</h1>
  <p class="text-body-secondary">Pick the plan that fits you. You can change it later.</p>
  <div class="btn-group" role="group" aria-label="Billing period">
    <a class="btn btn-sm {{ $interval === 'month' ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('app.plans.choose', ['interval' => 'month']) }}">Monthly</a>
    <a class="btn btn-sm {{ $interval === 'year' ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('app.plans.choose', ['interval' => 'year']) }}">Yearly</a>
  </div>
</div>

@unless ($catalog->configured())
  <div class="alert alert-warning">Paid plans are not available yet. You can start on the Free plan.</div>
@endunless

<form method="POST" action="{{ route('app.billing.checkout') }}">@csrf
  <input type="hidden" name="interval" value="{{ $interval }}">
  <div class="row g-3 justify-content-center">
    @foreach ($plans as $p)
      @php
        $price = $p->priceCents($interval);
        $sell = $p->is_free || $catalog->sellable($p, $interval);
        $trial = ! $p->is_free && $trialFor($p);
        $local = $p->is_free ? null : $localPrice($price);
      @endphp
      <div class="col-md-6 col-xl-4">
        <div class="card h-100 {{ $p->badge ? 'border-primary' : '' }}">
          <div class="card-body d-flex flex-column">
            <div>
              <span class="h5">{{ $p->name }}</span>
              @if ($p->badge)<span class="badge bg-primary-subtle text-primary-emphasis">{{ $p->badge }}</span>@endif
              <div class="text-body-secondary">{{ $p->description }}</div>
            </div>
            <div class="my-3">
              @if ($p->is_free)
                <span class="h3">Free</span>
              @else
                @if ($interval === 'year' && $p->hasYearlyDiscount())
                  <span class="text-decoration-line-through text-body-secondary">{{ $fmt($p->yearlyFullCents()) }}</span>
                  <span class="badge bg-success-subtle text-success-emphasis">Save {{ $p->yearly_discount_percent }}%</span><br>
                @endif
                <span class="h3">{{ $fmt($price) }}</span><span class="text-body-secondary"> / {{ $interval === 'year' ? 'year' : 'month' }}</span>
                @if ($local)<div class="small text-body-secondary">about {{ $local }}</div>@endif
              @endif
            </div>

            {{-- FEATURES: paste the same feature list markup you use on the /pricing page here --}}
            <ul class="list-unstyled small flex-grow-1">
              {{-- @foreach ($p->featureList() as $f) <li>✓ {{ $f }}</li> @endforeach --}}
            </ul>

            @if ($p->is_free)
              <button class="btn btn-outline-primary" type="submit" formaction="{{ route('app.plans.free') }}">Continue with Free</button>
            @elseif (! $sell)
              <span class="text-body-secondary small">Not available for this billing period.</span>
            @else
              <button class="btn btn-primary" type="submit" name="plan_id" value="{{ $p->id }}">
                {{ $trial ? 'Start '.$p->trial_days.'-day free trial' : 'Subscribe' }}
              </button>
              @if ($trial)<span class="small text-body-secondary mt-1">A card is needed. Cancel before it ends and you pay nothing.</span>@endif
            @endif
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="row justify-content-center mt-3"><div class="col-md-4">
    <label class="form-label" for="coupon">Discount code (optional)</label>
    <input class="form-control" id="coupon" name="coupon" value="{{ old('coupon') }}" maxlength="40" autocomplete="off">
  </div></div>
</form>

<p class="small text-body-secondary text-center mt-3">You are charged in US dollars{{ $cur !== 'USD' ? '. The price in '.$cur.' is an estimate.' : '' }}</p>
@endsection