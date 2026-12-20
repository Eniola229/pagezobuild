@extends('layouts.dashboard', ['area' => 'app'])
@section('title', $site->name)
@section('heading', $site->name)

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    @if ($site->supports('store'))
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.products', $site) }}">Shop</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.orders', $site) }}">Orders</a>
    @endif
    @if ($site->supports('bookings'))
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.bookings', $site) }}">Bookings</a>
    @endif
    @if ($site->supports('courses'))
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.courses', $site) }}">Courses</a>
    @endif
    @if ($site->hasBackend())
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.studio', ['site' => $site->id]) }}">Marketing Studio</a>
    @endif
    @if ($site->supports('donations'))
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.donations', $site) }}">Donations</a>
    @endif
    @if ($site->supports('store'))
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.reviews', $site) }}">Reviews</a>
    @endif
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.support', $site) }}">Support</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.newsletter', $site) }}">Newsletter</a>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        @php
            $canBuildAi = ($aiFeature['enabled'] ?? false) && ($aiReady ?? false);
            $canEditAi = ($aiEditFeature['enabled'] ?? false) && ($aiEditReady ?? false);
        @endphp
        @if ($canBuildAi || $canEditAi)
        <style>
            .aic-log{height:min(52vh,420px);overflow-y:auto;padding:.25rem .15rem .5rem;display:flex;flex-direction:column;gap:.7rem}
            .aic-row{display:flex;gap:.55rem;max-width:100%}
            .aic-row.me{justify-content:flex-end}
            .aic-av{flex:0 0 28px;height:28px;border-radius:50%;background:var(--bs-primary-bg-subtle);color:var(--bs-primary);display:flex;align-items:center;justify-content:center;font-size:.8rem}
            .aic-bub{max-width:min(86%,560px);padding:.55rem .8rem;border-radius:14px;background:var(--bs-tertiary-bg);white-space:pre-wrap;word-break:break-word;font-size:.92rem;line-height:1.5}
            .aic-row.me .aic-bub{background:var(--bs-primary);color:#fff;border-bottom-right-radius:4px}
            .aic-row:not(.me) .aic-bub{border-top-left-radius:4px}
            .aic-bub.fail{background:var(--bs-danger-bg-subtle);color:var(--bs-danger-text-emphasis)}
            .aic-meta{font-size:.72rem;opacity:.7;margin-top:.3rem}
            .aic-acts{display:flex;flex-wrap:wrap;gap:.35rem;margin-top:.5rem}
            .aic-dots span{display:inline-block;width:6px;height:6px;margin-right:3px;border-radius:50%;background:currentColor;opacity:.35;animation:aicp 1.1s infinite}
            .aic-dots span:nth-child(2){animation-delay:.15s}.aic-dots span:nth-child(3){animation-delay:.3s}
            @keyframes aicp{0%,80%,100%{opacity:.25}40%{opacity:1}}
            .aic-chips{display:flex;flex-wrap:wrap;gap:.4rem;margin:.4rem 0 .6rem}
            .aic-chip{border:1px solid var(--bs-border-color);background:var(--bs-body-bg);border-radius:999px;padding:.25rem .7rem;font-size:.8rem;cursor:pointer}
            .aic-chip:hover{border-color:var(--bs-primary);color:var(--bs-primary)}
        </style>
        <div class="card mb-3" id="ai-chat-card"
             data-messages-url="{{ route('app.sites.ai.messages', $site) }}"
             data-send-url="{{ route('app.sites.ai.send', $site) }}"
             data-undo-url="{{ route('app.sites.ai.undo', [$site, '__ID__']) }}"
             data-blank="{{ $aiBlank ? 1 : 0 }}" data-can-build="{{ $canBuildAi ? 1 : 0 }}" data-can-edit="{{ $canEditAi ? 1 : 0 }}">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h2 class="h5 mb-0"><x-icon name="sparkles" /> AI builder</h2>
                    <span class="small text-body-secondary">{{ $credits['credits']['remaining'] }} credits left &middot; shared with the page editor</span>
                </div>
                <div class="aic-log" id="aic-log" role="log" aria-live="polite"></div>
                <div class="aic-chips" id="aic-chips"></div>
                <form id="aic-form" autocomplete="off">
                    <textarea class="form-control mb-2" id="aic-input" rows="2" maxlength="2000" required></textarea>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <select class="form-select form-select-sm w-auto" id="aic-page" aria-label="Which page">
                            <option value="">Page: pick from my message</option>
                            @foreach ($site->pages as $pg)<option value="{{ $pg->id }}">{{ $pg->title }}</option>@endforeach
                        </select>
                        @if ($canBuildAi)
                        <div class="form-check form-switch mb-0 {{ $aiBlank ? 'd-none' : '' }}" id="aic-rebuild-wrap">
                            <input class="form-check-input" type="checkbox" id="aic-rebuild"><label class="form-check-label small" for="aic-rebuild">Rebuild whole site</label>
                        </div>
                        @endif
                        <button class="btn btn-primary ms-auto" type="submit" id="aic-send"><x-icon name="sparkles" /> <span id="aic-send-label">Send</span></button>
                    </div>
                    <div class="small text-danger mt-2 d-none" id="aic-error"></div>
                </form>
            </div>
        </div>
        @elseif (! ($aiFeature['enabled'] ?? false))
            <div class="card mb-3"><div class="card-body small text-body-secondary"><x-icon name="sparkles" /> The AI builder is not on your plan. Upgrade to describe changes in plain words and have your site built for you.</div></div>
        @else
            <div class="card mb-3"><div class="card-body small text-body-secondary"><x-icon name="sparkles" /> The AI is not switched on yet. The site owner adds a provider key and model in Admin, AI Models.</div></div>
        @endif

        <div class="card mb-3" id="site-pages-card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <span class="badge {{ $site->isPublished() ? 'bg-success' : 'bg-secondary' }} me-2">{{ $site->isPublished() ? 'Live' : 'Draft' }}</span>
                        <a href="{{ $site->publicUrl() }}" target="_blank" rel="noopener">{{ $site->publicUrl() }} <x-icon name="globe" /></a>
                    </div>
                    <div class="d-flex gap-2">
                        @if ($site->isPublished())
                            <form method="POST" action="{{ route('app.sites.unpublish', $site) }}">@csrf<button class="btn btn-outline-secondary btn-sm" type="submit">Unpublish</button></form>
                        @else
                            <form method="POST" action="{{ route('app.sites.publish', $site) }}">@csrf<button class="btn btn-success btn-sm" type="submit"><x-icon name="power" /> Publish</button></form>
                        @endif
                    </div>
                </div>

                <h2 class="h6 text-body-secondary">Pages</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Title</th><th>Address</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($site->pages as $page)
                            <tr>
                                <td>{{ $page->title }} @if($page->is_home)<span class="badge bg-light text-dark">home</span>@endif</td>
                                <td>/{{ $page->slug === 'home' ? '' : $page->slug }}</td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-primary btn-sm" href="{{ route('app.sites.editor', [$site, $page]) }}"><x-icon name="pencil" /> Edit</a>
                                    <form class="d-inline" method="POST" action="{{ route('app.sites.pages.destroy', [$site, $page]) }}" onsubmit="return confirm('Delete this page?')">@csrf<button class="btn btn-outline-secondary btn-sm" type="submit"><x-icon name="trash-2" /></button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-body-secondary">No pages yet. Add one, apply a template, or build with AI.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <form method="POST" action="{{ route('app.sites.pages.store', $site) }}" class="row g-2 mt-3">
                    @csrf
                    <div class="col-8 col-md-6"><input class="form-control" type="text" name="title" maxlength="160" placeholder="New page title, e.g. About us" required></div>
                    <div class="col-4 col-md-3"><button class="btn btn-outline-primary w-100" type="submit"><x-icon name="plus" /> Add page</button></div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h6 text-body-secondary">Apply a template (replaces all pages)</h2>
                <form method="POST" action="{{ route('app.sites.template', $site) }}" class="row g-2 align-items-end" onsubmit="return confirm('Replace ALL pages of this site with the template?')">
                    @csrf
                    <div class="col-8 col-md-6">
                        <select class="form-select" name="template_key" required>
                            <option value="">Choose a template...</option>
                            @foreach (\App\Models\SiteTemplate::where('is_active', true)->orderBy('sort_order')->get() as $t)
                                <option value="{{ $t->key }}">{{ $t->category }}: {{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4 col-md-3"><button class="btn btn-outline-primary w-100" type="submit">Apply</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5"><x-icon name="settings" /> Site settings</h2>
                <form method="POST" action="{{ route('app.sites.update', $site) }}">
                    @csrf
                    <x-field name="name" label="Site name" :value="$site->name" required />
                    <x-field name="whatsapp_number" label="WhatsApp number" :value="$site->setting('whatsapp_number')" hint="Digits only, with country code, e.g. 2348012345678. Used by WhatsApp buttons." />
                    <div class="mb-3">
                        <label class="form-label" for="f-custom-head">Custom code in HEAD (your tracking tags)</label>
                        <textarea class="form-control font-monospace" id="f-custom-head" name="custom_head" rows="3" placeholder="<!-- Meta Pixel, Google Analytics, TikTok Pixel... -->">{{ $site->setting('custom_head') }}</textarea>
                        <div class="form-text">Runs only on this site. Meta, TikTok and Google tags are allowed here.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="f-custom-body">Custom code before BODY end</label>
                        <textarea class="form-control font-monospace" id="f-custom-body" name="custom_body_end" rows="3">{{ $site->setting('custom_body_end') }}</textarea>
                    </div>
                    <x-asset-field name="favicon_url" label="Favicon (the small icon in the browser tab)" kinds="image" mode="url" :value="$site->setting('favicon_url')" button="Choose or upload an icon" hint="Pick one from your assets or upload a new one. A square picture works best." />
                    <x-asset-field name="og_image" label="Share image (shown when your link is shared)" kinds="image" mode="url" :value="$site->setting('og_image')" button="Choose or upload a picture" hint="Pick one from your assets or upload a new one. A wide picture (1200 x 630) looks best." />
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="hide_from_ai" value="1" id="f-hide-ai" @checked($site->setting('hide_from_ai'))>
                        <label class="form-check-label" for="f-hide-ai">Ask AI crawlers not to index this site</label>
                    </div>
                    <button class="btn btn-primary" type="submit">Save settings</button>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h5"><x-icon name="globe" /> Custom domains</h2>
                @if ($domainsEnabled)
                    <p class="small text-body-secondary">{{ $site->domains->count() }} of {{ $domainQuota }} on your plan.</p>
                    @foreach ($site->domains as $d)
                        <div class="border rounded p-2 mb-2">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <strong>{{ $d->host }}</strong>
                                <span class="badge {{ $d->status === 'active' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $d->status }}</span>
                            </div>
                            @if ($d->isPending())
                                @php $dm = app(\App\Services\Domains\DomainManager::class); $ins = $dm->instructions($d); @endphp
                                <div class="small mt-2"><strong>Connect it in these steps</strong> (server driver: <code>{{ $dm->driver() }}</code>):</div>
                                <ol class="small mb-2">
                                    @if ($dm->driver() === 'cpanel_addon')
                                        <li>In cPanel open <strong>Domains &rarr; Create a new domain</strong>, enter <code>{{ $d->host }}</code> and save (keep the offered document root). This teaches the server to answer for your domain.</li>
                                        <li>At the registrar where you bought the domain, open its DNS editor (delete any default @ / www records first).</li>
                                    @elseif ($dm->driver() === 'manual')
                                        <li>Open the DNS editor at your domain registrar.</li>
                                    @else
                                        <li>Nothing needed in your own Cloudflare account: the platform registers <code>{{ $d->host }}</code> as a Cloudflare-for-SaaS custom hostname automatically.</li>
                                        <li>At your domain registrar, open the DNS editor (if the domain is in Cloudflare, keep the orange-cloud proxy on).</li>
                                    @endif
                                    <li>Add this ownership proof record: <code>TXT {{ $ins['txt']['name'] }} = {{ $ins['txt']['value'] }}</code></li>
                                    <li>Point the domain at the site: <code>{{ $ins['root']['type'] }} {{ $ins['root']['name'] }} = {{ $ins['root']['value'] }}</code>, then <code>{{ $ins['www']['type'] }} {{ $ins['www']['name'] }} = {{ $ins['www']['value'] }}</code></li>
                                    <li>Return here and press <strong>Check now</strong> (DNS takes minutes to hours). SSL is issued automatically afterwards: {{ $ins['ssl_note'] }}</li>
                                </ol>
                                <form method="POST" action="{{ route('app.sites.domains.check', [$site, $d]) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-primary" type="submit">Check now</button></form>
                            @endif
                            <form method="POST" action="{{ route('app.sites.domains.destroy', [$site, $d]) }}" class="d-inline" onsubmit="return confirm('Remove {{ $d->host }}?')">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Remove</button></form>
                        </div>
                    @endforeach
                    <form method="POST" action="{{ route('app.sites.domains.store', $site) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-8"><input class="form-control" type="text" name="host" maxlength="190" placeholder="myshop.com" required></div>
                        <div class="col-4"><button class="btn btn-outline-primary w-100" type="submit">Add domain</button></div>
                    </form>
                @else
                    <p class="small text-body-secondary mb-0">Custom domains are not on your plan. Upgrade to connect your own domain.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h6 text-body-secondary">Danger zone</h2>
                <form method="POST" action="{{ route('app.sites.destroy', $site) }}" onsubmit="return confirm('Delete {{ $site->name }} and ALL its pages for ever?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm" type="submit"><x-icon name="trash-2" /> Delete site</button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
@if ($canBuildAi || $canEditAi)
<script>
(function () {
    var card = document.getElementById('ai-chat-card');
    if (!card) { return; }
    var csrf = '{{ csrf_token() }}';
    var editors = @json($site->pages->mapWithKeys(fn ($pg) => [$pg->id => route('app.sites.editor', [$site, $pg])]));
    var log = document.getElementById('aic-log'), chips = document.getElementById('aic-chips');
    var form = document.getElementById('aic-form'), input = document.getElementById('aic-input');
    var errBox = document.getElementById('aic-error'), sendBtn = document.getElementById('aic-send');
    var pageSel = document.getElementById('aic-page'), rebuild = document.getElementById('aic-rebuild');
    var wrap = document.getElementById('aic-rebuild-wrap');
    var blank = card.dataset.blank === '1', canBuild = card.dataset.canBuild === '1', canEdit = card.dataset.canEdit === '1';
    var messages = [], busy = false, queue = '', timer = null, sending = false, wasBusy = false;

    function setMode() {
        input.placeholder = blank
            ? 'Describe your business and what the site should have. Example: I run a small bakery in Austin. I want a home page, a menu and a contact page.'
            : 'Tell me what to change. Example: make the hero button green, or add an FAQ about delivery to the home page.';
        document.getElementById('aic-send-label').textContent = (blank || (rebuild && rebuild.checked)) ? 'Build my site' : 'Send';
        if (wrap) { wrap.classList.toggle('d-none', blank); }
        pageSel.classList.toggle('d-none', blank || (rebuild && rebuild.checked));
    }
    if (rebuild) { rebuild.addEventListener('change', setMode); }

    function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text != null) { e.textContent = text; } return e; }
    function api(method, url, body) {
        return fetch(url, { method: method, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: body ? JSON.stringify(body) : undefined })
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) { var e = new Error(j.message || 'Something went wrong. Please try again.'); e.status = r.status; throw e; } return j; }); });
    }

    function welcome() {
        var row = el('div', 'aic-row'); row.appendChild(el('div', 'aic-av', '✦'));
        row.appendChild(el('div', 'aic-bub', blank
            ? 'Hi! Tell me about your business and I will build your whole website: the pages, the wording and the colours. You will see each step here, and you can fine-tune everything afterwards.'
            : 'Hi! Tell me what to change on your site and I will do it. I can edit the wording, colours and sections of any page. Everything we say here also shows in the page editor.'));
        return row;
    }

    function bubble(m) {
        var me = m.role === 'user';
        var row = el('div', 'aic-row' + (me ? ' me' : ''));
        if (!me) { row.appendChild(el('div', 'aic-av', '✦')); }
        var b = el('div', 'aic-bub' + (m.status === 'failed' ? ' fail' : ''));
        if (!me && (m.status === 'queued' || m.status === 'working')) {
            var dots = el('span', 'aic-dots'); dots.appendChild(el('span')); dots.appendChild(el('span')); dots.appendChild(el('span'));
            b.appendChild(dots);
            var phase = m.status === 'queued' ? 'Waiting to start' : (m.phase || 'Working');
            b.appendChild(document.createTextNode(' ' + phase + '...'));
            if (m.status === 'queued' && m.age > 45 && queue !== 'sync') {
                b.appendChild(el('div', 'aic-meta', 'Still waiting for the queue worker. Start it with: php artisan queue:work'));
            }
        } else {
            b.appendChild(document.createTextNode(m.body));
        }
        var meta = [];
        if (m.source === 'editor') { meta.push('from the page editor'); }
        if (m.undone) { meta.push('undone'); }
        if (meta.length) { b.appendChild(el('div', 'aic-meta', meta.join(' · '))); }

        if (!me && m.status === 'done') {
            var acts = el('div', 'aic-acts');
            (m.pages || []).forEach(function (p) {
                if (!editors[p.id]) { return; }
                var a = el('a', 'btn btn-sm btn-outline-primary', 'Open ' + p.title + ' in editor'); a.href = editors[p.id]; a.target = '_blank'; a.rel = 'noopener';
                acts.appendChild(a);
            });
            if (m.can_undo) {
                var u = el('button', 'btn btn-sm btn-outline-secondary', 'Undo this'); u.type = 'button';
                u.onclick = function () {
                    if (!confirm('Put your pages back the way they were before this change?')) { return; }
                    u.disabled = true;
                    api('POST', card.dataset.undoUrl.replace('__ID__', m.id)).then(function (d) { apply(d); refreshPages(); }).catch(function (e) { u.disabled = false; showError(e.message); });
                };
                acts.appendChild(u);
            }
            if (acts.childNodes.length) { b.appendChild(acts); }
        }
        row.appendChild(b);
        return row;
    }

    function render() {
        var nearBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 80;
        log.innerHTML = '';
        log.appendChild(welcome());
        messages.forEach(function (m) { log.appendChild(bubble(m)); });
        if (nearBottom || sending) { log.scrollTop = log.scrollHeight; }

        chips.innerHTML = '';
        var last = messages.length ? messages[messages.length - 1] : null;
        var list = last && last.role === 'ai' && last.status === 'done' ? (last.suggestions || []) : [];
        if (!messages.length && blank) { list = ['A modern website for my bakery with a menu, about page and contact page', 'A portfolio site for a photographer with a gallery and booking page', 'An online shop that sells handmade candles']; }
        if (!busy) {
            list.forEach(function (t) {
                var c = el('button', 'aic-chip', t); c.type = 'button';
                c.onclick = function () { input.value = t; input.focus(); };
                chips.appendChild(c);
            });
        }
        sendBtn.disabled = busy || sending;
    }

    function showError(t) { errBox.textContent = t; errBox.classList.remove('d-none'); }

    function apply(d) {
        messages = d.messages || messages;
        busy = !!d.busy; queue = d.queue || queue;
        render();
        if (wasBusy && !busy) { onFinished(); }
        wasBusy = busy;
        schedule();
    }

    function onFinished() {
        var last = messages.filter(function (m) { return m.role === 'ai'; }).pop();
        if (last && last.status === 'done' && (last.pages || []).length) { blank = false; setMode(); refreshPages(); }
    }

    // Re-draw the page list after the AI changed the site, without reloading the whole screen.
    function refreshPages() {
        fetch(window.location.href, { headers: { 'Accept': 'text/html' } }).then(function (r) { return r.text(); }).then(function (html) {
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var fresh = doc.getElementById('site-pages-card'), cur = document.getElementById('site-pages-card');
            if (fresh && cur) { cur.innerHTML = fresh.innerHTML; }
        }).catch(function () {});
    }

    function poll() {
        api('GET', card.dataset.messagesUrl).then(apply).catch(function () { schedule(); });
    }
    function schedule() {
        clearTimeout(timer);
        timer = setTimeout(poll, document.hidden ? 15000 : (busy ? 2000 : 8000));
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var text = input.value.trim();
        if (!text || busy || sending) { return; }
        var wholeSite = blank || (rebuild && rebuild.checked);
        if (!blank && wholeSite && !confirm('Rebuild the whole site from this description? All pages are replaced (you can press Undo afterwards).')) { return; }
        errBox.classList.add('d-none');
        sending = true; render();
        api('POST', card.dataset.sendUrl, { message: text, mode: wholeSite ? 'build' : 'auto', page_id: wholeSite ? null : (pageSel.value || null) })
            .then(function (d) {
                input.value = ''; sending = false;
                if (rebuild) { rebuild.checked = false; setMode(); }
                messages = messages.concat(d.messages || []); busy = true; wasBusy = true; queue = d.queue || queue;
                render(); schedule();
            })
            .catch(function (ex) { sending = false; render(); showError(ex.message); });
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
    });
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(); } });

    setMode(); render(); poll();
})();
</script>
@endif
@endpush
@endsection
