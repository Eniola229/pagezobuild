@extends('layouts.site')
@section('content')
@php
  $fmt = fn (int $c) => \App\Support\Money::usd($c);
  $limits = config('billing.limits');

  // Format a limit value; null means "not included".
  $showLimit = function ($v, $unit) {
      if ($v <= 0) return null;
      return $unit === 'MB'
          ? ($v >= 1024 ? rtrim(rtrim(number_format($v / 1024, 1), '0'), '.').' GB' : $v.' MB')
          : number_format($v);
  };

  // One query per plan, reused by the cards and the table.
  $enabled    = $plans->mapWithKeys(fn ($p) => [$p->id => $p->features()->wherePivot('enabled', true)->orderBy('name')->get()]);
  $featureIds = $enabled->map(fn ($c) => $c->pluck('id')->all());
  $allFeatures = $enabled->collapse()->unique('id')->sortBy('name');

  $href = fn ($p) => $p->is_free
      ? route('register', ['plan' => $p->slug])
      : route('app.billing.start', ['slug' => $p->slug, 'interval' => $interval]);
  $cta = fn ($p) => $p->is_free ? 'Start free' : ($p->trial_days ? 'Start free trial' : 'Get '.$p->name);

  // Limits worth showing as a row (at least one plan has it).
  $limitRows = collect($limits)->filter(fn ($def, $key) => $plans->contains(fn ($p) => $p->limit($key) > 0));
  $cols = $plans->count() + 1;
@endphp

<section class="pz-section pz-wrap pz-center">
  <span class="pz-chip"><x-icon name="tag" /> Pricing</span>
  <h1>Plans that grow with you</h1>
  <p class="pz-lead">Billed in US dollars. Cancel any time.</p>
  <div>
    <span class="pz-switch" role="group" aria-label="Billing period">
      <a class="{{ $interval === 'month' ? 'on' : '' }}" href="{{ route('pricing', ['interval' => 'month', 'currency' => $currency]) }}">Monthly</a>
      <a class="{{ $interval === 'year' ? 'on' : '' }}" href="{{ route('pricing', ['interval' => 'year', 'currency' => $currency]) }}">Yearly <span class="pz-save">Save {{ (int) ($plans->where('is_free', false)->first()?->yearly_discount_percent ?? 20) }}%</span></a>
    </span>
  </div>

  {{-- Plan cards --}}
  <div class="pz-plans">
    @foreach ($plans as $p)
      @php
        $price = $p->priceCents($interval);
        $local = ($p->is_free || $currency === 'USD') ? null : $rates->format($price, $currency);
        $top = collect();
        foreach ($limits as $key => [$label, $unit]) {
            $shown = $showLimit($p->limit($key), $unit);
            if ($shown !== null) $top->push($label.': '.$shown);
        }
        foreach ($enabled[$p->id] as $f) $top->push($f->name);
        if ($p->trial_days) $top->push($p->trial_days.'-day free trial');
      @endphp
      <div class="pz-plan pz-reveal {{ $p->badge ? 'pop' : '' }}">
        <div class="pz-plan-top">
          <h3>{{ $p->name }}</h3>
          @if ($p->badge)<span class="pz-badge">{{ $p->badge }}</span>@endif
        </div>

        @if ($p->is_free)
          <div class="pz-price">$0<small> / month</small></div>
        @else
          <div class="pz-price">{{ $fmt($price) }}<small> / {{ $interval === 'year' ? 'year' : 'month' }}</small></div>
          @if ($interval === 'year' && $p->hasYearlyDiscount())
            <div class="pz-plan-sub"><span class="pz-old">{{ $fmt($p->yearlyFullCents()) }}</span> <span class="pz-save">Save {{ $p->yearly_discount_percent }}%</span></div>
          @elseif ($local)
            <div class="pz-plan-sub">about {{ $local }}</div>
          @endif
        @endif

        <p class="pz-plan-desc">{{ $p->description }}</p>
        <a class="pz-btn {{ $p->badge ? 'pz-btn-primary' : 'pz-btn-dark' }} pz-btn-block" href="{{ $href($p) }}">{{ $cta($p) }}</a>

        <div class="pz-plan-inc">What's included</div>
        <ul>
          @foreach ($top->take(6) as $line)<li>{{ $line }}</li>@endforeach
        </ul>
        @if ($top->count() > 6)<a class="pz-plan-more" href="#compare">See all {{ $top->count() }} features</a>@endif
      </div>
    @endforeach
  </div>

  <p class="pz-lead" style="margin:28px auto 0"><strong>Not sure which plan?</strong> Start on Free. You can upgrade later with one click.</p>
  <p class="pz-note">You are charged in US dollars.@if ($currency !== 'USD') The price in {{ $currency }} is an estimate from the latest exchange rate. Your bank may use its own rate.@endif.</p>
</section>

{{-- Comparison table --}}
<section id="compare" class="pz-section pz-wrap">
  <h2 class="pz-center">Compare plans</h2>
  <div class="pz-cmp-wrap">
    <table class="pz-cmp">
      <thead>
        <tr>
          <th scope="col"><span class="pz-sr">Feature</span></th>
          @foreach ($plans as $p)
            <th scope="col" class="{{ $p->badge ? 'pop' : '' }}">
              @if ($p->badge)<span class="pz-cmp-badge">{{ $p->badge }}</span>@endif
              <span class="pz-cmp-name">{{ $p->name }}</span>
              <a class="pz-btn {{ $p->badge ? 'pz-btn-primary' : 'pz-btn-dark' }}" href="{{ $href($p) }}">{{ $p->is_free ? 'Start free' : 'Get started' }}</a>
            </th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @if ($limitRows->isNotEmpty())
          <tr class="pz-cmp-group"><th scope="colgroup" colspan="{{ $cols }}">Usage and limits</th></tr>
          @foreach ($limitRows as $key => [$label, $unit])
            <tr>
              <th scope="row">{{ $label }}</th>
              @foreach ($plans as $p)
                @php $shown = $showLimit($p->limit($key), $unit); @endphp
                <td class="{{ $p->badge ? 'pop' : '' }}">
                  @if ($shown !== null){{ $shown }}@else<span class="pz-cross" role="img" aria-label="Not included"></span>@endif
                </td>
              @endforeach
            </tr>
          @endforeach
        @endif

        @if ($allFeatures->isNotEmpty())
          <tr class="pz-cmp-group"><th scope="colgroup" colspan="{{ $cols }}">Features</th></tr>
          @foreach ($allFeatures as $f)
            <tr>
              <th scope="row">{{ $f->name }}</th>
              @foreach ($plans as $p)
                <td class="{{ $p->badge ? 'pop' : '' }}">
                  @if (in_array($f->id, $featureIds[$p->id], true))<span class="pz-tick" role="img" aria-label="Included"></span>@else<span class="pz-cross" role="img" aria-label="Not included"></span>@endif
                </td>
              @endforeach
            </tr>
          @endforeach
        @endif

        @if ($plans->contains(fn ($p) => $p->trial_days))
          <tr>
            <th scope="row">Free trial</th>
            @foreach ($plans as $p)
              <td class="{{ $p->badge ? 'pop' : '' }}">@if ($p->trial_days){{ $p->trial_days }} days @else<span class="pz-cross" role="img" aria-label="Not included"></span>@endif</td>
            @endforeach
          </tr>
        @endif
      </tbody>
    </table>
  </div>
</section>

<section class="pz-section pz-wrap"><h2 class="pz-center">Questions</h2><div class="pz-faq" style="margin-top:24px">@foreach (array_slice($c['faq'], 2, 5) as [$q, $a])<details><summary>{{ $q }}</summary><p>{{ $a }}</p></details>@endforeach</div></section>
@endsection