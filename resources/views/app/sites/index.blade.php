@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'My sites')
@section('heading', 'My sites')

@section('content')
<style>
.tpl-pick{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;margin-top:8px}
.tpl-card{position:relative;border:2px solid #dee2e6;border-radius:10px;padding:10px;display:flex;flex-direction:column;gap:6px;cursor:pointer;background:var(--pz-panel,#fff)}
.tpl-card:hover{border-color:#adb5bd}
.tpl-card.sel{border-color:#0d6efd;box-shadow:0 0 0 3px rgba(13,110,253,.15)}
.tpl-card input{position:absolute;opacity:0;pointer-events:none}
.tpl-thumb{position:relative;display:block;aspect-ratio:4/3;overflow:hidden;border:1px solid #dee2e6;border-radius:6px;background:#fff}
.tpl-thumb iframe{position:absolute;top:0;left:0;width:360%;height:360%;border:0;transform:scale(.28);transform-origin:0 0;pointer-events:none}
.tpl-thumb.blank{display:flex;align-items:center;justify-content:center;border:2px dashed #ced4da;background:#f8f9fa;color:#6c757d;font-size:.9rem;text-align:center;padding:8px}
.tpl-card strong{font-size:.95rem}
.tpl-card small{color:#6c757d;line-height:1.35}
.create-bar{position:sticky;bottom:0;z-index:20;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;background:var(--pz-panel,#fff);border-top:1px solid #dee2e6;box-shadow:0 -6px 16px rgba(0,0,0,.06);margin:8px -1rem -1rem;padding:12px 1rem;border-radius:0 0 .375rem .375rem}
.create-bar .picked{font-size:.9rem;color:#6c757d}
</style>
<div class="row g-3 align-items-stretch mb-4">
    <div class="col-12"><x-alerts /></div>
</div>

<div class="pz-create" id="create-ways">
    <a class="primary" href="#{{ (($aiFeature['enabled'] ?? false) && ($aiReady ?? false)) ? 'ai-start' : 'new-site' }}"><x-icon name="wand-sparkles" /><strong>Describe it</strong><span>Type what you do and the AI builds your website.</span></a>
    <a href="#new-site"><x-icon name="layout-template" /><strong>Pick a design</strong><span>Start from a ready-made template and change it.</span></a>
    <a href="#new-site" data-blank-start><x-icon name="file-text" /><strong>Start blank</strong><span>Begin with an empty page and add things yourself.</span></a>
</div>

<h2 class="h5 mb-3">Your websites</h2>
<div class="row g-3 mb-4">
    @foreach ($sites as $mySite)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card h-100 pz-site-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <h2 class="h5 mb-0">{{ $mySite->name }}</h2>
                        <span class="badge {{ $mySite->isPublished() ? 'bg-success' : 'bg-secondary' }}">{{ $mySite->isPublished() ? 'Live' : 'Draft' }}</span>
                    </div>
                    <p class="text-body-secondary small mb-0">
                        <x-icon name="globe" /> {{ $mySite->slug }}.{{ config('pagezo.primary_domain') }}
                        @if ($mySite->activeDomain()) &middot; {{ $mySite->activeDomain()->host }}@endif
                    </p>
                    <p class="text-body-secondary small mb-0">{{ $mySite->pages_count }} page{{ $mySite->pages_count === 1 ? '' : 's' }}</p>
                    <div class="pz-site-actions">
                        <a class="btn btn-primary btn-sm" href="{{ route('app.sites.show', $mySite) }}"><x-icon name="pencil" /> Edit</a>
                        @if ($mySite->isPublished())
                            <a class="btn btn-outline-secondary btn-sm" href="{{ $mySite->publicUrl() }}" target="_blank" rel="noopener"><x-icon name="eye" /> Open site</a>
                        @else
                            <form method="POST" action="{{ route('app.sites.publish', $mySite) }}" class="d-inline">@csrf<button class="btn btn-outline-secondary btn-sm" type="submit"><x-icon name="power" /> Publish</button></form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    @if ($sites->isEmpty())
        <div class="col-12"><x-empty title="No websites yet" text="Choose one of the three ways above to make your first one.">
            <a class="btn btn-primary" href="#new-site">Create a website</a>
        </x-empty></div>
    @endif
</div>

@if (($aiFeature['enabled'] ?? false) && ($aiReady ?? false))
<div class="row g-3 mt-2" id="ai-start">
    <div class="col-12">
        <div class="card border-0 shadow-sm" style="border-left:4px solid var(--pz-coral,#ff6b5b)!important">
            <div class="card-body">
                <h2 class="h5"><x-icon name="wand-sparkles" /> Describe your website and the AI builds it</h2>
                <p class="text-body-secondary">Write one or two sentences about your business. The AI creates the site and writes the pages; you can edit everything afterwards. Uses your monthly AI credits ({{ $credits['credits']['remaining'] }} left this month). Prefer to start from a design? Pick a template further down.</p>
                <form method="POST" action="{{ route('app.sites.store') }}" class="row g-3">@csrf
                    <input type="hidden" name="template_key" value="">
                    <div class="col-12">
                        <label class="form-label" for="ai-desc">What is your website for?</label>
                        <textarea id="ai-desc" class="form-control @error('ai_prompt') is-invalid @enderror" name="ai_prompt" rows="3" maxlength="2000" required placeholder="Example: I run a small bakery in Austin. I want a home page, a menu page with prices in dollars, an about page and a contact page.">{{ old('ai_prompt') }}</textarea>
                        @error('ai_prompt')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="ai-name">Site name</label>
                        <input id="ai-name" class="form-control @error('name') is-invalid @enderror" name="name" maxlength="120" required value="{{ old('name') }}" placeholder="Sunrise Bakery">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="ai-slug">Web address</label>
                        <div class="input-group"><input id="ai-slug" class="form-control @error('slug') is-invalid @enderror" name="slug" maxlength="60" required value="{{ old('slug') }}" placeholder="sunrise-bakery" pattern="[a-z0-9]+(-[a-z0-9]+)*"><span class="input-group-text">.{{ config('pagezo.primary_domain') }}</span></div>
                        @error('slug')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="ai-type">Type of website</label>
                        <select id="ai-type" class="form-select" name="site_type" onchange="document.getElementById('ai-kind-wrap').classList.toggle('d-none', this.value !== 'other')">
                            @foreach ($siteTypes as $k => $label)<option value="{{ $k }}" @selected(old('site_type', 'business') === $k)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 {{ old('site_type') === 'other' ? '' : 'd-none' }}" id="ai-kind-wrap">
                        <label class="form-label" for="ai-kind">What kind of website?</label>
                        <input id="ai-kind" class="form-control" name="site_kind" maxlength="80" value="{{ old('site_kind') }}" placeholder="e.g. wedding invitation">
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit"><x-icon name="sparkles" /> Build my site with AI</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var n = document.getElementById('ai-name'), s = document.getElementById('ai-slug');
    if (! n || ! s) return;
    var touched = !! s.value;
    s.addEventListener('input', function () { touched = true; });
    n.addEventListener('input', function () {
        if (touched) return;
        s.value = n.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60);
    });
})();
</script>
@endif

@php
    $pickedKey = old('template_key', request('template_key'));
    $pickedName = $templates->firstWhere('key', $pickedKey)?->name ?? 'Blank site';
@endphp

<div class="row g-3 mt-2" id="new-site">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Pick a design or start blank</h2>
                <form method="POST" action="{{ route('app.sites.store') }}" class="row g-3">
                    @csrf
                    <div class="col-12 col-md-4"><x-field name="name" label="Site name" :value="old('name')" required placeholder="Adebayo Fabrics" /></div>
                    <div class="col-12 col-md-4">
                        <div class="mb-3">
                            <label class="form-label" for="f-slug">Free address</label>
                            <div class="input-group">
                                <input id="f-slug" class="form-control @error('slug') is-invalid @enderror" type="text" name="slug" value="{{ old('slug') }}" placeholder="adebayo-fabrics" required pattern="[a-z0-9]+(-[a-z0-9]+)*">
                                <span class="input-group-text">.{{ config('pagezo.primary_domain') }}</span>
                            </div>
                            @error('slug')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="mb-3">
                            <label class="form-label" for="f-type">What kind of site</label>
                            <select id="f-type" class="form-select" name="site_type" onchange="document.getElementById('kind-wrap').classList.toggle('d-none', this.value !== 'other');document.getElementById('type-note').textContent=this.options[this.selectedIndex].dataset.note||'';">
                                @foreach ($siteTypes as $k => $label)
                                    <option value="{{ $k }}" data-note="{{ in_array($k, ['store', 'services', 'courses'], true) ? 'Comes with built-in tools: '.['store' => 'products, orders and checkout.', 'services' => 'services, availability and bookings.', 'courses' => 'courses, students and protected downloads.'][$k] : 'A design-only website: pages, contact form and newsletter sign-up. No store, bookings or courses.' }}" @selected(old('site_type') === $k || (! old('site_type') && $k === 'business'))>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text" id="type-note">A design-only website: pages, contact form and newsletter sign-up. No store, bookings or courses.</div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 {{ old('site_type') === 'other' ? '' : 'd-none' }}" id="kind-wrap">
                        <x-field name="site_kind" label="What is the website for?" :value="old('site_kind')" placeholder="A restaurant, a church, a school, a wedding..." hint="Any kind of site works. The AI builder uses this to write the right pages." />
                    </div>

                    <div class="col-12">
                        <label class="form-label d-block mb-1">Template <span class="text-body-secondary fw-normal">(optional, you can skip this)</span></label>
                        <p class="text-body-secondary small mb-2">You don't have to choose one. Keep "Blank site" to start empty, or pick a ready-made design. Every word, price and picture can be edited afterwards.</p>

                        @php
                            $pick = "var f=this.closest('form');f.querySelectorAll('.tpl-card').forEach(function(c){c.classList.remove('sel');});this.closest('.tpl-card').classList.add('sel');var p=document.getElementById('picked-tpl');if(p){p.textContent=this.dataset.name;}";
                        @endphp

                        <div class="mb-3">
                            <div class="tpl-pick">
                                @php($blankChecked = ! $pickedKey)
                                <label class="tpl-card {{ $blankChecked ? 'sel' : '' }}">
                                    <input type="radio" name="template_key" value="" data-name="Blank site" @checked($blankChecked) onchange="{{ $pick }}">
                                    <span class="tpl-thumb blank">Start with an empty site</span>
                                    <strong>Blank site</strong>
                                    <small>Add sections yourself, or use the AI builder.</small>
                                </label>
                            </div>
                        </div>

                        @foreach ($templates->groupBy('category') as $cat => $group)
                            <div class="mb-3">
                                <span class="badge text-bg-light mb-1">{{ $cat }}</span>
                                <div class="tpl-pick">
                                    @foreach ($group as $t)
                                        @php($checked = $pickedKey === $t->key)
                                        <label class="tpl-card {{ $checked ? 'sel' : '' }}">
                                            <input type="radio" name="template_key" value="{{ $t->key }}" data-name="{{ $t->name }}" @checked($checked) onchange="{{ $pick }}">
                                            <span class="tpl-thumb"><iframe src="{{ route('templates.preview', $t->key) }}" loading="lazy" tabindex="-1" title="Live preview of the {{ $t->name }} template"></iframe></span>
                                            <strong>{{ $t->name }}</strong>
                                            <small>{{ $t->description }}</small>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Floating create bar: stays at the bottom of the screen while the form is in view --}}
                    <div class="create-bar" id="create-bar">
                        <span class="picked">Template: <strong id="picked-tpl">{{ $pickedName }}</strong></span>
                        <button class="btn btn-primary" type="submit"><x-icon name="plus" /> Create site</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var card = document.querySelector('#new-site .card');
    var bar = document.getElementById('create-bar');
    if (!card || !bar) { return; }

    function place() {
        var r = card.getBoundingClientRect();
        var visible = r.top < window.innerHeight - 80 && r.bottom > 120;
        bar.style.left = r.left + 'px';
        bar.style.width = r.width + 'px';
        bar.classList.toggle('show', visible);
    }

    window.addEventListener('resize', place, { passive: true });
    document.addEventListener('scroll', place, true); // also catches scrolling inside layout containers
    place();
})();
</script>
@endsection