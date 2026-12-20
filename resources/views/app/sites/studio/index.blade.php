@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Marketing Studio')
@section('heading', 'Marketing Studio')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

@php
    $tools = [
        ['id' => 'video', 'icon' => 'film', 'title' => 'Ads video', 'f' => 'video', 'r' => 'video', 'ph' => 'Describe your ad. Example: A 5 second ad for my handmade soap, bright and friendly, ends with "Order today".', 'hint' => 'A short ad video in any shape. A picture is optional. It takes a few minutes.', 'sizes' => true],
        ['id' => 'flyer', 'icon' => 'image-plus', 'title' => 'Flyer', 'f' => 'flyer', 'r' => 'flyer', 'ph' => 'Tell me what the flyer says. Example: Weekend sale on handmade soap, 20% off until Sunday.', 'hint' => 'A promo picture in any size. Pictures are optional.', 'sizes' => true, 'ask' => true],
        ['id' => 'copy', 'icon' => 'pen-line', 'title' => 'Ad copy', 'f' => 'copy', 'r' => 'copy', 'ph' => 'What are you promoting? Example: New batch of shea butter, free delivery in Lagos.', 'hint' => 'Three ready-to-post captions.', 'channel' => true],
        ['id' => 'remove_bg', 'icon' => 'scissors', 'title' => 'Remove background', 'f' => 'flyer', 'r' => 'image', 'ph' => 'Attach the pictures you want cut out, then press send.', 'hint' => 'One result per picture, on a transparent background.', 'needs' => true],
        ['id' => 'enhance', 'icon' => 'sparkles', 'title' => 'Enhance picture', 'f' => 'flyer', 'r' => 'image', 'ph' => 'Attach the photos you want improved, then press send.', 'hint' => 'Sharper, cleaner, better light. One result per picture.', 'needs' => true],
    ];
    $firstOn = collect($tools)->first(fn ($t) => ($features[$t['f']] ?? false) && ($rolesReady[$t['r']] ?? false)) ?? $tools[0];
@endphp

<div class="studio-hero">
    <h2 class="studio-title">What do you want to make today?</h2>
    <p class="text-body-secondary mb-3">Pick what you want to make, tell me about it in your own words, and press send. You do not need a website, product or picture.</p>

    <div class="studio-chips" role="tablist" aria-label="What to make">
        @foreach ($tools as $t)
            @php($on = ($features[$t['f']] ?? false) && ($rolesReady[$t['r']] ?? false))
            <button type="button" class="studio-chip {{ $t['id'] === $firstOn['id'] ? 'active' : '' }}" data-tool="{{ $t['id'] }}" data-on="{{ $on ? 1 : 0 }}"
                data-ph="{{ $t['ph'] }}" data-hint="{{ $t['hint'] }}" data-sizes="{{ ! empty($t['sizes']) ? 1 : 0 }}" data-ask="{{ ! empty($t['ask']) ? 1 : 0 }}" data-channel="{{ ! empty($t['channel']) ? 1 : 0 }}" data-needs="{{ ! empty($t['needs']) ? 1 : 0 }}"
                data-off="{{ $on ? '' : (($features[$t['f']] ?? false) ? 'Not switched on yet by the platform.' : 'Not included in your plan.') }}">
                <x-icon :name="$t['icon']" /> {{ $t['title'] }}
            </button>
        @endforeach
    </div>

    <div class="studio-box">
        <div id="ask-purpose" class="studio-ask d-none">
            <div class="fw-semibold mb-1">What is this flyer for?</div>
            <div class="d-flex flex-wrap gap-2">
                @foreach (['A sale or discount', 'An event', 'A new product', 'Opening or launch', 'An announcement', 'Hiring', 'Something else'] as $o)
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-purpose="{{ $o }}">{{ $o }}</button>
                @endforeach
            </div>
        </div>
        <textarea id="f-brief" class="studio-text" rows="4" maxlength="1500" aria-label="Describe what you want"></textarea>
        <div id="pick-selected" class="d-flex flex-wrap gap-2 px-3"></div>
        <div class="studio-bar">
            <div class="studio-bar-left">
                <x-asset-field name="studio_inputs" kinds="image" :multiple="true" :max="6" button="Add pictures" />
                <div id="size-wrap" class="d-none">
                    <select id="f-size" class="form-select form-select-sm" aria-label="Size">
                        <option value="landscape">Wide (16:9)</option><option value="portrait">Tall (9:16)</option><option value="square">Square (1:1)</option><option value="custom">Custom size...</option>
                    </select>
                </div>
                <div id="custom-wrap" class="d-none d-flex gap-1 align-items-center">
                    <input id="f-w" class="form-control form-control-sm" style="width:84px" type="number" min="256" max="4096" placeholder="Width"><span>x</span>
                    <input id="f-h" class="form-control form-control-sm" style="width:84px" type="number" min="256" max="4096" placeholder="Height">
                </div>
                <select id="f-channel" class="form-select form-select-sm d-none" aria-label="Where will the copy be posted?">
                    <option value="instagram">For Instagram</option><option value="tiktok">For TikTok</option><option value="whatsapp">For WhatsApp</option><option value="facebook">For Facebook</option>
                </select>
            </div>
            <button type="button" class="studio-send" id="studio-send" aria-label="Send">Make it <x-icon name="rocket" /></button>
        </div>
    </div>
    <div class="form-text mt-2" id="tool-hint"></div>
    <div class="small text-danger mt-2 d-none" id="gen-error"></div>

    <details class="mt-3" @if($site) open @endif>
        <summary class="fw-semibold">Use one of my websites <span class="text-body-secondary fw-normal">(optional, uses its real products and prices)</span></summary>
        <div class="row g-3 mt-1">
            <div class="col-12 col-lg-4">
                <label class="form-label" for="f-site">Website</label>
                <select id="f-site" class="form-select" onchange="window.location='{{ route('app.studio') }}'+(this.value?'?site='+this.value:'')">
                    <option value="">None, just use what I typed</option>
                    @foreach ($sites as $s)<option value="{{ $s->id }}" @selected($site && $s->id === $site->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            @if ($site)
            <div class="col-12 col-lg-4">
                <label class="form-label" for="f-product">Product <span class="text-body-secondary">(optional)</span></label>
                <select id="f-product" class="form-select"><option value="">None</option>@foreach ($products as $p)<option value="{{ $p['id'] }}">{{ $p['name'] }}</option>@endforeach</select>
            </div>
            <div class="col-12 col-lg-4">
                <label class="form-label" for="f-course">Course <span class="text-body-secondary">(optional)</span></label>
                <select id="f-course" class="form-select"><option value="">None</option>@foreach ($courses as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}</option>@endforeach</select>
            </div>
            <div class="col-12"><div id="tray-product" class="d-none"><div class="small text-body-secondary mb-1">Pictures of the chosen product or course (click to use)</div><div class="d-flex flex-wrap gap-2" data-grid></div></div></div>
            @endif
        </div>
    </details>
</div>

<div class="d-flex flex-wrap gap-4 small text-body-secondary mb-3">
    <span>AI credits left: <strong>{{ $credits['credits']['remaining'] }}</strong></span>
    <span>Videos left: <strong>{{ $credits['videos']['remaining'] }}</strong></span>
    <span>Flyers and picture edits left: <strong>{{ $credits['flyers']['remaining'] }}</strong></span>
</div>

<div class="card mb-4"><div class="card-body d-flex flex-wrap align-items-center gap-3">
    <div class="flex-grow-1"><div class="mb-1"><x-icon name="monitor" /> <span class="fw-semibold">Screen demo recorder</span></div>
    <p class="small text-body-secondary mb-0">Record your screen, a window or a browser tab with a styled background and smooth zoom. No website needed. Only the finished video is uploaded.</p></div>
    <a class="btn btn-primary btn-sm" href="{{ route('app.studio.recorder', $site ? ['site' => $site->id] : []) }}">Open recorder</a>
</div></div>

<div class="card">
    <div class="card-body">
        <h2 class="h5">Your creations</h2>
        <div class="row g-3" id="studio-list">
            @forelse ($items as $item)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card h-100"><div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-light text-dark">{{ ['remove_bg' => 'background removed', 'enhance' => 'enhanced', 'flyer' => 'flyer', 'copy' => 'ad copy', 'video' => 'ads video'][$item->tool] ?? ($item->role === 'screen_demo' ? 'screen demo' : $item->role) }}</span>
                            <span class="badge {{ $item->status === 'done' ? 'bg-success' : ($item->status === 'failed' ? 'bg-danger' : 'bg-secondary') }}">{{ $item->status }}</span>
                        </div>
                        @if ($item->output_kind === 'image' && $item->url())
                            <img src="{{ $item->url() }}" alt="" style="max-width:100%;border-radius:10px;{{ $item->tool === 'remove_bg' ? 'background:repeating-conic-gradient(#e5e7eb 0% 25%,#fff 0% 50%) 50%/16px 16px' : '' }}">
                            @if ($item->text)<p class="small text-body-secondary mt-2 mb-0">{{ $item->text }}</p>@endif
                        @elseif ($item->output_kind === 'video' && $item->url())
                            <video controls style="max-width:100%;border-radius:10px" src="{{ $item->url() }}"></video>
                        @elseif ($item->output_kind === 'text' && $item->text)
                            <pre class="small mb-2" style="white-space:pre-wrap;font-family:inherit">{{ $item->text }}</pre>
                        @elseif ($item->error)
                            <p class="small text-danger mb-0">{{ $item->error }}</p>
                        @else
                            <p class="small text-body-secondary mb-0">Working... refresh in a few minutes.</p>
                        @endif
                        <div class="d-flex gap-2 mt-2 flex-wrap">
                            @if ($item->url())<a class="btn btn-sm btn-outline-secondary" href="{{ $item->url() }}" download target="_blank" rel="noopener">Download</a>@endif
                            @if ($item->output_kind === 'text' && $item->text)<button class="btn btn-sm btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(this.closest('.card-body').querySelector('pre').textContent)">Copy</button>@endif
                            <form method="POST" action="{{ route('app.studio.items.destroy', $item) }}" onsubmit="return confirm('Delete this output?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                        </div>
                        <div class="small text-body-secondary mt-1">{{ $item->product?->name ?? $item->course?->title ?? \Illuminate\Support\Str::limit((string) $item->brief, 50) }}@if($item->site) · {{ $item->site->name }}@endif · {{ $item->created_at?->format('d M H:i') }}</div>
                    </div></div>
                </div>
            @empty
                <div class="col-12 text-body-secondary">Nothing made yet. Type what you want above and press a tool.</div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<style>
.studio-title{font-size:1.6rem;font-weight:700;margin-bottom:.25rem}
.studio-chips{display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:.75rem}
.studio-chip{border:1px solid var(--bs-border-color);background:var(--bs-body-bg);color:inherit;border-radius:999px;padding:.4rem .9rem;font-weight:600;font-size:.9rem;cursor:pointer}
.studio-chip .pz-icon{width:16px;height:16px;vertical-align:-3px}
.studio-chip.active{background:var(--bs-primary);border-color:var(--bs-primary);color:#fff}
.studio-chip[data-on="0"]{opacity:.55}
.studio-box{border:1px solid var(--bs-border-color);border-radius:18px;background:var(--bs-body-bg);box-shadow:0 6px 24px rgba(0,0,0,.06);overflow:hidden}
.studio-ask{padding:12px 16px 0}
.studio-text{width:100%;border:0;outline:0;resize:vertical;padding:16px;background:transparent;color:inherit;font-size:1.05rem;min-height:110px}
.studio-bar{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-top:1px solid var(--bs-border-color);flex-wrap:wrap}
.studio-bar-left{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.studio-bar-left .pzf{margin:0}
.studio-bar-left .pzf-items{margin:0 .5rem 0 0}
.studio-bar-left .pzf{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.studio-bar-left .pzf-item{width:44px;height:44px}
.studio-send{border:0;background:var(--bs-primary);color:#fff;font-weight:700;border-radius:12px;padding:.55rem 1.2rem;cursor:pointer}
.studio-send:disabled{opacity:.6}
.studio-send .pz-icon{width:16px;height:16px;vertical-align:-3px}
.pick-thumb{width:64px;height:64px;object-fit:cover;border-radius:8px;border:2px solid transparent;cursor:pointer}.pick-thumb.on{border-color:var(--bs-primary)}
</style>
<script>
(function () {
    var csrf = '{{ csrf_token() }}';
    var products = @json($products), courses = @json($courses);
    var field = document.querySelector('[data-pz-field][data-name="studio_inputs"]');
    var extraKeys = {}; // pictures taken from a product or course
    var err = document.getElementById('gen-error');
    var tool = '{{ $firstOn['id'] }}', purpose = '';
    var brief = document.getElementById('f-brief'), hint = document.getElementById('tool-hint');
    var sizeSel = document.getElementById('f-size');

    function showErr(t) { err.textContent = t; err.classList.remove('d-none'); }
    function keys() {
        var k = (field && field._items ? field._items.map(function (i) { return i.key; }) : []).concat(Object.keys(extraKeys));
        return k.filter(function (v, i) { return v && k.indexOf(v) === i; }).slice(0, 6);
    }

    function setTool(chip) {
        document.querySelectorAll('.studio-chip').forEach(function (c) { c.classList.toggle('active', c === chip); });
        tool = chip.dataset.tool; err.classList.add('d-none');
        brief.placeholder = chip.dataset.ph;
        hint.textContent = chip.dataset.off || chip.dataset.hint;
        document.getElementById('size-wrap').classList.toggle('d-none', chip.dataset.sizes !== '1');
        document.getElementById('ask-purpose').classList.toggle('d-none', chip.dataset.ask !== '1');
        document.getElementById('f-channel').classList.toggle('d-none', chip.dataset.channel !== '1');
        if (chip.dataset.sizes !== '1') { document.getElementById('custom-wrap').classList.add('d-none'); } else { sizeSel.dispatchEvent(new Event('change')); }
        document.getElementById('studio-send').disabled = chip.dataset.on !== '1';
    }
    document.querySelectorAll('.studio-chip').forEach(function (c) { c.addEventListener('click', function () { setTool(c); }); });
    sizeSel.addEventListener('change', function () { document.getElementById('custom-wrap').classList.toggle('d-none', sizeSel.value !== 'custom' || document.getElementById('size-wrap').classList.contains('d-none')); });
    document.querySelectorAll('[data-purpose]').forEach(function (b) { b.addEventListener('click', function () {
        purpose = b.dataset.purpose;
        document.querySelectorAll('[data-purpose]').forEach(function (x) { x.classList.toggle('btn-secondary', x === b); x.classList.toggle('btn-outline-secondary', x !== b); });
        if (!brief.value) { brief.focus(); }
    }); });

    // Pictures of the chosen product or course
    var tray = document.getElementById('tray-product');
    function showTray() {
        if (!tray) { return; }
        var p = document.getElementById('f-product'), c = document.getElementById('f-course');
        var rows = p && p.value ? products : (c && c.value ? courses : []);
        var id = p && p.value ? p.value : (c ? c.value : '');
        var row = rows.filter(function (r) { return r.id === id; })[0];
        var grid = tray.querySelector('[data-grid]'); grid.innerHTML = ''; extraKeys = {};
        if (!row || !row.images.length) { tray.classList.add('d-none'); return; }
        row.images.forEach(function (im) { var i = document.createElement('img'); i.src = im.url; i.alt = ''; i.dataset.key = im.key; i.className = 'pick-thumb'; grid.appendChild(i); });
        tray.classList.remove('d-none');
    }
    document.addEventListener('click', function (e) {
        var t = e.target.closest('.pick-thumb'); if (!t) { return; }
        if (extraKeys[t.dataset.key]) { delete extraKeys[t.dataset.key]; } else { extraKeys[t.dataset.key] = 1; }
        t.classList.toggle('on', !!extraKeys[t.dataset.key]);
    });
    ['f-product', 'f-course'].forEach(function (id) { var s = document.getElementById(id); if (s) { s.addEventListener('change', function () {
        var o = id === 'f-product' ? 'f-course' : 'f-product'; if (s.value && document.getElementById(o)) { document.getElementById(o).value = ''; } showTray(); }); } });

    var send = document.getElementById('studio-send');
    send.addEventListener('click', function () {
        err.classList.add('d-none');
        var chip = document.querySelector('.studio-chip.active');
        if (chip.dataset.on !== '1') { showErr(chip.dataset.off); return; }
        var p = document.getElementById('f-product'), c = document.getElementById('f-course');
        var size = '';
        if (chip.dataset.sizes === '1') {
            size = sizeSel.value;
            if (size === 'custom') {
                var w = parseInt(document.getElementById('f-w').value, 10), h = parseInt(document.getElementById('f-h').value, 10);
                if (!(w >= 256 && w <= 4096 && h >= 256 && h <= 4096)) { showErr('Custom size: width and height must each be between 256 and 4096.'); return; }
                size = w + 'x' + h;
            }
        }
        if (tool === 'flyer' && !purpose && !brief.value.trim() && !(p && p.value) && !(c && c.value)) { showErr('First choose what the flyer is for, then tell me a little about it.'); return; }
        var body = { site_id: '{{ $site?->id }}', product_id: p ? p.value : '', course_id: c ? c.value : '', brief: brief.value, input_keys: keys() };
        if (size) { body.size = size; }
        if (tool === 'flyer' && purpose) { body.purpose = purpose; }
        if (tool === 'copy') { body.channel = document.getElementById('f-channel').value; }
        send.disabled = true; var old = send.innerHTML; send.textContent = 'Working...';
        fetch('{{ route('app.studio.create', ['kind' => 'KINDTOKEN']) }}'.replace('KINDTOKEN', tool), {
            method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify(body)
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); }).then(function (r) {
            if (!r.ok) { throw new Error(r.j.message || 'The studio could not finish that.'); }
            if (r.j.note) { window.alert(r.j.note); }
            window.location.reload();
        }).catch(function (ex) { showErr(ex.message); send.disabled = false; send.innerHTML = old; });
    });
    setTool(document.querySelector('.studio-chip.active'));
})();
</script>
@endpush
@endsection
