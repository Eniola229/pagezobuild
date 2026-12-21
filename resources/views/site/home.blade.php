@extends('layouts.site', ['home' => true])
@section('content')
@php $h = $c['hero']; @endphp
<section class="pz-hero-wrap">
<span class="pz-orb a" aria-hidden="true"></span><span class="pz-orb b" aria-hidden="true"></span>
<div class="pz-hero pz-wrap">
  <span class="pz-chip pz-rise"><x-icon name="sparkles" /> {{ $h['chip'] ?? 'Free to start. No card needed.' }}</span>
  <h1 class="pz-rise" style="--i:1">{!! str_replace(e($h['em'] ?? ''), '<em>'.e($h['em'] ?? '').'</em>', e($h['title'])) !!}</h1>
  <p class="pz-lead pz-center pz-hero-sub-text pz-rise" style="--i:2">{{ $h['sub'] }}</p>
  <form class="pz-prompt pz-rise" style="--i:3" method="GET" action="{{ route('register') }}">
    <div class="pz-prompt-pip" aria-hidden="true"><span class="pz-bubble">{{ $h['pip'] ?? 'Start here!' }}</span><x-mascot :size="70" mood="wave" /></div>
    <label class="pz-sr" for="hero-prompt">What do you do?</label>
    <textarea id="hero-prompt" name="prompt" rows="2" maxlength="300" placeholder="{{ $h['prompt'] }}" data-examples="{{ json_encode($h['examples'] ?? []) }}"></textarea>
    <div class="pz-prompt-bar">
      <span class="pz-prompt-hint"><x-icon name="wand-sparkles" /> The AI builds it for you</span>
      <button class="pz-btn pz-btn-dark pz-btn-lg" type="submit">{{ $h['cta'] }} <x-icon name="arrow-right" /></button>
    </div>
  </form>
  @if (! empty($h['ideas']))
  <div class="pz-ideas pz-rise" style="--i:4"><span class="pz-ideas-label">Not sure what to type? Tap one:</span>
    @foreach ($h['ideas'] as [$label, $text])<button type="button" class="pz-idea" data-idea="{{ $text }}">{{ $label }}</button>@endforeach
  </div>
  @endif
  <div class="pz-hero-sub pz-rise" style="--i:5">
    @if (config('services.google.client_id') && ! auth('web')->check())<a class="pz-btn pz-btn-ghost" href="{{ route('google.redirect') }}">Continue with Google</a>@endif
    <a class="pz-btn pz-btn-ghost" href="{{ route('templates') }}">Or pick a ready-made design</a>
  </div>
  @if (! empty($h['promises']))<ul class="pz-promises pz-rise" style="--i:6">@foreach ($h['promises'] as $p)<li><x-icon name="circle-check" /> {{ $p }}</li>@endforeach</ul>@endif

  {{-- Studio: tells people they can also make ads, videos and flyers --}}
  <div class="pz-studio-strip pz-rise" style="--i:7">
    <div class="pz-studio-head">
      <span class="pz-studio-tag"><x-icon name="megaphone" /> Pagezo Studio</span>
      <strong>Your website is just the start. Make your ads, videos and flyers too.</strong>
      <span>Chat with the AI, say what you sell, and get ready-made posts and adverts to share. No design skills needed.</span>
    </div>
    <ul class="pz-studio-cards">
      <li><span class="pz-studio-ico"><x-icon name="megaphone" /></span><div><b>Ads</b><small>Short adverts for WhatsApp, Instagram and Facebook</small></div></li>
      <li><span class="pz-studio-ico"><x-icon name="video" /></span><div><b>Videos</b><small>Promo videos that show off what you sell</small></div></li>
      <li><span class="pz-studio-ico"><x-icon name="image" /></span><div><b>Flyers</b><small>Posters and flyers you can share or print</small></div></li>
    </ul>
    <a class="pz-btn pz-btn-ghost" href="{{ route('feature', 'ai-studio') }}">See what Studio can make <x-icon name="arrow-right" /></a>
  </div>

  <div class="pz-hero-media pz-pop" style="--i:8"><x-media slot_key="home.hero_media" tint="2" label="A website being built in {{ \App\Support\Brand::name() }}" /></div>
</div>
</section>

@if (! empty($c['simple']))
<section class="pz-simple pz-reveal"><p>{!! $c['simple'] !!}</p></section>
@endif

@if (! empty($c['audience']))
<div class="pz-marquee" aria-label="Who uses {{ \App\Support\Brand::name() }}"><div class="pz-marquee-track">@foreach (array_merge($c['audience'], $c['audience']) as $a)<span @if ($loop->index >= count($c['audience'])) aria-hidden="true" @endif>{{ $a }}</span>@endforeach</div></div>
@endif

<section class="pz-section pz-wrap" id="how">
  <div class="pz-center"><span class="pz-eyebrow">How it works</span><h2>Four easy steps. That is all.</h2><p class="pz-lead">If you can send a text message, you can make a website.</p></div>
  <div class="pz-steps" style="margin-top:40px">
    @foreach ($c['how'] as $n => [$t, $d])
      <div class="pz-step pz-reveal"><x-media :slot_key="'home.how_'.($n + 1)" :tint="($n % 3) + 1" :label="$t" /><div class="pz-step-n"><span>{{ $n + 1 }}</span> Step {{ $n + 1 }}</div><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
    @endforeach
  </div>
  <p class="pz-center" style="margin-top:36px"><a class="pz-btn pz-btn-primary pz-btn-lg" href="{{ route('register') }}">Start free <x-icon name="arrow-right" /></a></p>
</section>

<section class="pz-wrap" aria-labelledby="do-title">
  <div class="pz-center"><span class="pz-eyebrow">What can you do with it?</span><h2 id="do-title">One website. Four ways to earn.</h2>
  <div class="pz-switcher" role="tablist" aria-label="Pick what you want to do">@foreach ($c['panels'] as $n => $p)<button type="button" role="tab" data-tab id="tab-{{ $n + 1 }}" aria-controls="panel-{{ $n + 1 }}" aria-selected="{{ $n === 0 ? 'true' : 'false' }}">{{ $p['tab'] ?? $p['title'] }}</button>@endforeach</div></div>
  @foreach ($c['panels'] as $n => $p)
  <div class="pz-tabpanel" data-tabpanel id="panel-{{ $n + 1 }}" role="tabpanel" aria-labelledby="tab-{{ $n + 1 }}">
    <div class="pz-split">
      <div>
        <h2>{{ $p['title'] }}</h2><p class="pz-lead">{{ $p['lead'] }}</p>
        <ul class="pz-points">@foreach ($p['cards'] as [$t, $d])<li><div><strong>{{ $t }}</strong><span>{{ $d }}</span></div></li>@endforeach</ul>
        <div class="pz-btn-row"><a class="pz-btn pz-btn-primary" href="{{ route('register') }}">Start free <x-icon name="arrow-right" /></a><a class="pz-btn pz-btn-ghost" href="{{ route('feature', $p['slug']) }}">See how it works</a></div>
      </div>
      <div class="pz-frame t{{ $p['tint'] }}"><div class="pz-frame-in"><x-media :slot_key="'home.panel_'.($n + 1)" :tint="$p['tint']" :label="$p['title']" /></div></div>
    </div>
    @if ($p['slug'] === 'ai-studio')@include('site.partials.studio-demos')@endif
  </div>
  @endforeach
</section>

<section class="pz-section-tight" aria-label="Template examples" style="margin-top:40px">
  <div class="pz-center pz-wrap" style="margin-bottom:12px"><span class="pz-eyebrow">Ready-made designs</span><h2>Pick a design. Make it yours.</h2><p class="pz-lead">Every design below is a real website you can start from today.</p></div>
  <div class="pz-carousel"><div class="pz-track" data-carousel>
    @forelse ($templates as $t)
      <div class="pz-card-show">
        <a class="pz-tpl-shot" href="{{ route('templates.preview', $t->key) }}" target="_blank" rel="noopener" aria-label="Open a live preview of the {{ $t->name }} template">
          <iframe src="{{ route('templates.preview', $t->key) }}" loading="lazy" tabindex="-1" title="Live preview of the {{ $t->name }} template"></iframe>
        </a>
        <div class="pz-card-cap"><strong>{{ $t->name }}</strong><span>{{ $t->categoryLabel() }}</span></div>
      </div>
    @empty
      @foreach ($c['showcase'] as $n => [$name, $tag])
        <div class="pz-card-show"><x-media :slot_key="'home.showcase_'.($n + 1)" :tint="($n % 3) + 1" :label="$name" /><div class="pz-card-cap"><strong>{{ $name }}</strong><span>{{ $tag }}</span></div></div>
      @endforeach
    @endforelse
  </div></div>
  <p class="pz-center" style="margin-top:20px"><a class="pz-btn pz-btn-ghost" href="{{ route('templates') }}">See every design <x-icon name="arrow-right" /></a></p>
</section>

<section class="pz-section pz-wrap pz-center">
  <span class="pz-eyebrow">Prices</span><h2>Start free. Pay only when you grow.</h2><p class="pz-lead">Prices are in US dollars. Cancel any time.</p>
  <div class="pz-plans">
    @foreach ($plans as $p)
      <div class="pz-plan pz-reveal {{ $p->badge ? 'pop' : '' }}"><div class="pz-plan-top"><h3>{{ $p->name }}</h3>@if($p->badge)<span class="pz-badge">{{ $p->badge }}</span>@endif</div>
        <div class="pz-price">{{ $p->is_free ? 'Free' : \App\Support\Money::usd($p->monthlyCents()) }}@unless($p->is_free)<small> / month</small>@endunless</div><p class="pz-plan-desc">{{ $p->description }}</p>
        <a class="pz-btn {{ $p->badge ? 'pz-btn-primary' : 'pz-btn-dark' }} pz-btn-block" href="{{ route('pricing') }}">{{ $p->is_free ? 'Start free' : 'See what is included' }}</a></div>
    @endforeach
  </div>
  <p style="margin-top:28px"><a class="pz-btn pz-btn-ghost" href="{{ route('pricing') }}">Compare all plans <x-icon name="arrow-right" /></a></p>
</section>

<section class="pz-section pz-wrap pz-faq-split">
  <div><span class="pz-eyebrow">Questions</span><h2>Got a question?</h2><p class="pz-lead">Quick answers in plain words.</p><a class="pz-btn pz-btn-ghost" href="{{ route('help') }}">Visit the help centre</a></div>
  <div class="pz-faq">@foreach ($c['faq'] as [$q, $a])<details name="faq" @if ($loop->first) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>@endforeach</div>
</section>

@if ($posts->count())
<section class="pz-section pz-wrap">
  <div style="display:flex;justify-content:space-between;align-items:end;flex-wrap:wrap;gap:12px"><h2>What's new</h2><a class="pz-btn pz-btn-ghost" href="{{ route('blog') }}">All posts</a></div>
  <div class="pz-grid-3" style="margin-top:24px">@foreach ($posts as $post)@include('site.partials.post-card', ['post' => $post])@endforeach</div>
</section>
@endif

<section class="pz-wrap"><div class="pz-cta pz-reveal"><x-mascot :size="110" mood="wave" /><h2>Your website can be live today.</h2><p>Tell us what you do. We do the hard part.</p><a class="pz-btn pz-btn-primary pz-btn-lg" href="{{ route('register') }}">Start free <x-icon name="arrow-right" /></a></div></section>
@endsection
