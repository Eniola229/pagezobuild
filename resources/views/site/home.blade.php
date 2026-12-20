@extends('layouts.site', ['home' => true])
@section('content')
<section class="pz-hero-wrap">
<div class="pz-hero pz-wrap">
  <span class="pz-chip"><x-icon name="sparkles" /> Free to start. No card needed.</span>
  <h1>{{ $c['hero']['title'] }}</h1>
  <p class="pz-lead pz-center pz-hero-sub-text">{{ $c['hero']['sub'] }}</p>
  <form class="pz-prompt" method="GET" action="{{ route('register') }}">
    <label class="pz-sr" for="hero-prompt">What do you do?</label>
    <textarea id="hero-prompt" name="prompt" rows="2" maxlength="300" placeholder="{{ $c['hero']['prompt'] }}"></textarea>
    <div class="pz-prompt-bar">
      <span class="pz-prompt-hint"><x-icon name="wand-sparkles" /> The AI builds it for you</span>
      <button class="pz-btn pz-btn-dark" type="submit">{{ $c['hero']['cta'] }} <x-icon name="arrow-right" /></button>
    </div>
  </form>
  <div class="pz-hero-sub">
    @if (config('services.google.client_id') && ! auth('web')->check())<a class="pz-btn pz-btn-ghost" href="{{ route('google.redirect') }}">Continue with Google</a>@endif
    <a class="pz-btn pz-btn-ghost" href="{{ route('templates') }}">Or pick a ready-made design</a>
  </div>
  <div class="pz-hero-media"><x-media slot_key="home.hero_media" tint="2" label="A website being built in {{ \App\Support\Brand::name() }}" /></div>
</div>
</section>

<section class="pz-section pz-wrap" id="how">
  <div class="pz-center"><span class="pz-chip">How it works</span><h2>Three easy steps. That is all.</h2><p class="pz-lead">If you can send a text message, you can make a website.</p></div>
  <div class="pz-steps" style="margin-top:36px">
    @foreach ($c['how'] as $n => [$t, $d])
      <div class="pz-step pz-reveal"><x-media :slot_key="'home.how_'.($n + 1)" :tint="($n % 3) + 1" :label="$t" /><div class="pz-step-n"><span>{{ $n + 1 }}</span> Step {{ $n + 1 }}</div><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
    @endforeach
  </div>
  <p class="pz-center" style="margin-top:32px"><a class="pz-btn pz-btn-primary pz-btn-lg" href="{{ route('register') }}">Start free <x-icon name="arrow-right" /></a></p>
</section>

<section class="pz-section-tight" aria-label="Template examples">
  <div class="pz-center pz-wrap" style="margin-bottom:12px"><h2>Pick a design. Make it yours.</h2><p class="pz-lead">Every design below is a real website you can start from today.</p></div>
  <div class="pz-carousel"><div class="pz-track" data-carousel>
    @forelse ($templates as $t)
      <div class="pz-card-show">
        <a class="pz-tpl-shot" href="{{ route('templates.preview', $t->key) }}" target="_blank" rel="noopener" aria-label="Open a live preview of the {{ $t->name }} template">
          <iframe src="{{ route('templates.preview', $t->key) }}" loading="lazy" tabindex="-1" title="Live preview of the {{ $t->name }} template"></iframe>
        </a>
        <div class="pz-card-cap"><strong>{{ $t->name }}</strong><span>{{ $t->category }}</span></div>
      </div>
    @empty
      @foreach ($c['showcase'] as $n => [$name, $tag])
        <div class="pz-card-show"><x-media :slot_key="'home.showcase_'.($n + 1)" :tint="($n % 3) + 1" :label="$name" /><div class="pz-card-cap"><strong>{{ $name }}</strong><span>{{ $tag }}</span></div></div>
      @endforeach
    @endforelse
  </div></div>
  <p class="pz-center" style="margin-top:20px"><a class="pz-btn pz-btn-ghost" href="{{ route('templates') }}">See every template</a></p>
</section>

<section class="pz-wrap">
  <div class="pz-center pz-wrap" style="margin-top:40px"><h2>What can you do with it?</h2>
  <div class="pz-tabs" role="navigation" aria-label="Jump to">@foreach ($c['panels'] as $n => $p)<a href="#panel-{{ $n + 1 }}">{{ $p['title'] }}</a>@endforeach</div></div>
  @foreach ($c['panels'] as $n => $p)
  <div class="pz-panel t{{ $p['tint'] }} pz-reveal" id="panel-{{ $n + 1 }}">
    <h2>{{ $p['title'] }}</h2><p class="pz-lead">{{ $p['lead'] }}</p>
    <div class="pz-panel-media"><x-media :slot_key="'home.panel_'.($n + 1)" :tint="$p['tint']" :label="$p['title']" /></div>
    @if ($p['slug'] === 'ai-studio')@include('site.partials.studio-demos')@endif
    <div class="pz-cards">
      @foreach ($p['cards'] as [$t, $d])<div class="pz-card"><h3>{{ $t }}</h3><p>{{ $d }}</p><a class="pz-more" href="{{ route('feature', $p['slug']) }}">See how it works <x-icon name="arrow-right" /></a></div>@endforeach
    </div>
  </div>
  @endforeach
</section>

<section class="pz-section pz-wrap pz-center">
  <h2>Start free. Pay only when you grow.</h2><p class="pz-lead">Prices are in US dollars. Cancel any time.</p>
  <div class="pz-plans">
    @foreach ($plans as $p)
      <div class="pz-plan {{ $p->badge ? 'pop' : '' }}"><h3>{{ $p->name }} @if($p->badge)<span class="pz-badge">{{ $p->badge }}</span>@endif</h3>
        <div class="pz-price">{{ $p->is_free ? 'Free' : \App\Support\Money::usd($p->monthlyCents()) }}@unless($p->is_free)<small> / month</small>@endunless</div><p style="margin-top:10px">{{ $p->description }}</p></div>
    @endforeach
  </div>
  <p style="margin-top:28px"><a class="pz-btn pz-btn-dark" href="{{ route('pricing') }}">Compare plans</a></p>
</section>

<section class="pz-section pz-wrap pz-faq-split">
  <div><h2>Got a question?</h2><p class="pz-lead">Quick answers in plain words.</p><a class="pz-btn pz-btn-ghost" href="{{ route('help') }}">Visit the help centre</a></div>
  <div class="pz-faq">@foreach ($c['faq'] as [$q, $a])<details><summary>{{ $q }}</summary><p>{{ $a }}</p></details>@endforeach</div>
</section>

@if ($posts->count())
<section class="pz-section pz-wrap">
  <div style="display:flex;justify-content:space-between;align-items:end;flex-wrap:wrap;gap:12px"><h2>What's new</h2><a class="pz-btn pz-btn-ghost" href="{{ route('blog') }}">All posts</a></div>
  <div class="pz-grid-3" style="margin-top:24px">@foreach ($posts as $post)@include('site.partials.post-card', ['post' => $post])@endforeach</div>
</section>
@endif

<section class="pz-wrap"><div class="pz-cta"><h2>Your website can be live today.</h2><p>Tell us what you do. We do the hard part.</p><a class="pz-btn pz-btn-primary pz-btn-lg" href="{{ route('register') }}">Start free <x-icon name="arrow-right" /></a></div></section>
@endsection
