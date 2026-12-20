@extends('layouts.site')
@section('content')
<section class="pz-section pz-wrap pz-center"><span class="pz-chip"><x-icon name="layout-template" /> Templates</span><h1>Start from a design made for you</h1><p class="pz-lead">Every template below is a real, working page rendered live from our own designs &mdash; not a mock-up. Pick the closest one, then swap in your own words, prices and pictures. Each comes with home, about and contact pages.</p></section>
<section class="pz-wrap">
  @if ($templates->isNotEmpty())
    @foreach ($templates->groupBy('category') as $cat => $group)
      <div class="pz-section-tight"><h2 style="font-size:1.8rem">{{ $cat }}</h2>
        <div class="pz-grid-3" style="margin-top:16px">@foreach ($group as $t)<div class="pz-card" style="padding:0;overflow:hidden">
          <a class="pz-tpl-shot" href="{{ route('templates.preview', $t->key) }}" target="_blank" rel="noopener" aria-label="Open a full-size live preview of the {{ $t->name }} template">
            <iframe src="{{ route('templates.preview', $t->key) }}" loading="lazy" tabindex="-1" title="Live preview of the {{ $t->name }} template"></iframe>
          </a>
          <div style="padding:16px 20px">
            <strong>{{ $t->name }}</strong>
            <p style="margin:6px 0 0;color:var(--pz-muted)">{{ $t->description }}</p>
            <p style="margin:12px 0 0;font-size:.95rem"><a href="{{ route('templates.preview', $t->key) }}" target="_blank" rel="noopener">Open full preview</a> &nbsp;&middot;&nbsp; <a href="{{ auth('web')->check() ? route('app.sites.index', ['template_key' => $t->key]).'#new-site' : route('register') }}"><strong>Use this template</strong></a></p>
          </div>
        </div>@endforeach</div></div>
    @endforeach
  @else
    @foreach ($c['templates'] as $cat => $names)
      <div class="pz-section-tight"><h2 style="font-size:1.8rem">{{ $cat }}</h2>
        <div class="pz-grid-3" style="margin-top:16px">@foreach ($names as $i => $name)<div class="pz-card" style="padding:0;overflow:hidden"><x-media slot_key="none" :tint="($i % 3) + 1" :label="$name" class="" /><div style="padding:16px 20px"><strong>{{ $name }}</strong></div></div>@endforeach</div></div>
    @endforeach
  @endif
  <div class="pz-cta"><h2>Pick one and make it yours.</h2><p>Every template is fully editable.</p><a class="pz-btn pz-btn-primary pz-btn-lg" href="{{ route('register') }}">Start free</a></div>
</section>
@endsection
