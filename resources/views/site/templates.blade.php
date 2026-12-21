@extends('layouts.site')
@section('content')
<section class="pz-section pz-wrap pz-center"><span class="pz-chip"><x-icon name="layout-template" /> Designs</span><h1>Start from a design made for you</h1><p class="pz-lead">Every template below is a real, working page rendered live from our own designs &mdash; not a mock-up. Pick the closest one, then swap in your own words, prices and pictures. Each comes with home, about and contact pages.</p></section>
<section class="pz-wrap">
  @if ($templates->isNotEmpty())
    @foreach ($templates->groupBy('category') as $cat => $group)
      <div class="pz-section-tight"><h2 style="font-size:1.8rem">{{ \App\Models\SiteTemplate::labelFor($cat) }}</h2>
        <div class="pz-grid-3" style="margin-top:16px">@foreach ($group as $t)<div class="pz-card pz-tpl-card pz-reveal">
          <a class="pz-tpl-shot" href="{{ route('templates.preview', $t->key) }}" target="_blank" rel="noopener" aria-label="Open a full-size live preview of the {{ $t->name }} template">
            <iframe src="{{ route('templates.preview', $t->key) }}" loading="lazy" tabindex="-1" title="Live preview of the {{ $t->name }} template"></iframe>
          </a>
          <div class="pz-tpl-body">
            <strong>{{ $t->name }}</strong>
            <p style="margin:6px 0 0;color:var(--pz-muted)">{{ $t->description }}</p>
            <div class="pz-tpl-actions"><a class="pz-btn pz-btn-primary" href="{{ auth('web')->check() ? route('app.sites.index', ['template_key' => $t->key]).'#new-site' : route('register') }}">Use this design</a><a class="pz-btn pz-btn-ghost" href="{{ route('templates.preview', $t->key) }}" target="_blank" rel="noopener">Preview</a></div>
          </div>
        </div>@endforeach</div></div>
    @endforeach
  @else
    @foreach ($c['templates'] as $cat => $names)
      <div class="pz-section-tight"><h2 style="font-size:1.8rem">{{ \App\Models\SiteTemplate::labelFor($cat) }}</h2>
        <div class="pz-grid-3" style="margin-top:16px">@foreach ($names as $i => $name)<div class="pz-card" style="padding:0;overflow:hidden"><x-media slot_key="none" :tint="($i % 3) + 1" :label="$name" class="" /><div style="padding:16px 20px"><strong>{{ $name }}</strong></div></div>@endforeach</div></div>
    @endforeach
  @endif
  <div class="pz-cta"><h2>Pick one and make it yours.</h2><p>Every template is fully editable.</p><a class="pz-btn pz-btn-primary pz-btn-lg" href="{{ route('register') }}">Start free</a></div>
</section>
@endsection
