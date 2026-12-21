@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Marketing Studio')
@section('heading', 'Marketing Studio')

@section('content')
@include('partials.studio-nav')
@php
    $asset = fn (string $path) => asset($path).(is_file(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');

    // family = which kind of result it makes; credit = which allowance it uses up.
    $tools = [
        ['id' => 'video', 'icon' => 'film', 'title' => 'Ads video', 'sub' => 'A short ad in any shape', 'f' => 'video', 'r' => 'video', 'kind' => 'video', 'credit' => 'videos',
            'ph' => 'Describe your ad. Example: A 5 second ad for my handmade soap, bright and friendly, ends with "Order today".',
            'hint' => 'Ad videos can be up to '.$adMax.' seconds. Choose the number of seconds. A picture is optional. Longer videos take longer to make.', 'sizes' => true,
            'ex' => ['A 5 second ad for my handmade soap, bright and friendly', 'Grand opening of my bakery this Saturday, warm and cosy']],
        ['id' => 'flyer', 'icon' => 'image-plus', 'title' => 'Flyer', 'sub' => 'A promo picture', 'f' => 'flyer', 'r' => 'flyer', 'kind' => 'image', 'credit' => 'flyers',
            'ph' => 'Tell me what the flyer says. Example: Weekend sale on handmade soap, 20% off until Sunday.',
            'hint' => 'A promo picture in any size. Pictures are optional.', 'sizes' => true, 'ask' => true,
            'ex' => ['Weekend sale on handmade soap, 20% off until Sunday', 'New shea butter batch, free delivery in Lagos']],
        ['id' => 'copy', 'icon' => 'pen-line', 'title' => 'Ad copy', 'sub' => 'Three ready captions', 'f' => 'copy', 'r' => 'copy', 'kind' => 'text', 'credit' => 'ai',
            'ph' => 'What are you promoting? Example: New batch of shea butter, free delivery in Lagos.',
            'hint' => 'Three ready-to-post captions.', 'channel' => true,
            'ex' => ['New batch of shea butter, free delivery in Lagos', 'Online coaching for first-time managers, starts in March']],
        ['id' => 'remove_bg', 'icon' => 'scissors', 'title' => 'Remove background', 'sub' => 'Cut out a subject', 'f' => 'flyer', 'r' => 'image', 'kind' => 'image', 'credit' => 'flyers',
            'ph' => 'Attach the pictures you want cut out, then press send.', 'hint' => 'One result per picture, on a transparent background.', 'needs' => true, 'ex' => []],
        ['id' => 'enhance', 'icon' => 'sparkles', 'title' => 'Enhance picture', 'sub' => 'Sharper, better light', 'f' => 'flyer', 'r' => 'image', 'kind' => 'image', 'credit' => 'flyers',
            'ph' => 'Attach the photos you want improved, then press send.', 'hint' => 'Sharper, cleaner, better light. One result per picture.', 'needs' => true, 'ex' => []],
    ];
    foreach ($tools as &$t) {
        $t['on'] = (bool) (($features[$t['f']] ?? false) && ($rolesReady[$t['r']] ?? false));
        $t['off'] = $t['on'] ? '' : (($features[$t['f']] ?? false) ? 'This is not available right now. Please try again later.' : 'Not included in your plan.');
    }
    unset($t);
    $firstOn = collect($tools)->first(fn ($t) => $t['on']) ?? $tools[0];
    $purposes = ['A sale or discount', 'An event', 'A new product', 'Opening or launch', 'An announcement', 'Hiring', 'Something else'];
    $channels = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook'];
@endphp

<link rel="stylesheet" href="{{ $asset('css/pz-studio.css') }}">

{{-- Icons the script draws into the feed (copied from here so they match the rest of the app). --}}
<div id="sw-icons" hidden>
    @foreach (['film', 'image-plus', 'image', 'pen-line', 'scissors', 'sparkles', 'wand-sparkles', 'monitor', 'pencil', 'download', 'copy', 'trash-2', 'x', 'rotate-ccw', 'clock', 'circle-check', 'triangle-alert', 'arrow-up', 'layers', 'check'] as $ic)
        <span data-i="{{ $ic }}"><x-icon :name="$ic" /></span>
    @endforeach
</div>

<div class="sw" id="studio">
    {{-- ===== Left: what to make and how ===== --}}
    <aside class="sw-panel" id="sw-panel" aria-label="Studio options">
        <div class="sw-panel-head">
            <span class="sw-panel-title"><x-icon name="wand-sparkles" /> Studio</span>
            <button type="button" class="sw-iconbtn" id="sw-reset" title="Start fresh (clears the box and options)" aria-label="Start fresh"><x-icon name="rotate-ccw" /></button>
        </div>

        <details class="sw-sec" data-sec="tools" open>
            <summary><span><x-icon name="sparkles" /> What to make</span><x-icon name="chevron-down" class="sw-chev" /></summary>
            <div class="sw-sec-body">
                <div class="sw-tools" role="tablist" aria-label="What to make">
                    @foreach ($tools as $t)
                        <button type="button" class="sw-tool {{ $t['id'] === $firstOn['id'] ? 'active' : '' }}" data-tool="{{ $t['id'] }}" data-on="{{ $t['on'] ? 1 : 0 }}" role="tab" aria-selected="{{ $t['id'] === $firstOn['id'] ? 'true' : 'false' }}">
                            <span class="sw-tool-ico"><x-icon :name="$t['icon']" /></span>
                            <span class="sw-tool-txt"><strong>{{ $t['title'] }}</strong><small>{{ $t['sub'] }}</small></span>
                        </button>
                    @endforeach
                </div>
                <div class="sw-note d-none" id="sw-edit-note"><x-icon name="pencil" /> You are editing a creation. Cancel the edit to pick a different tool.</div>
            </div>
        </details>

        <details class="sw-sec" data-sec="size" id="sec-size" open>
            <summary><span><x-icon name="layers" /> Size</span><x-icon name="chevron-down" class="sw-chev" /></summary>
            <div class="sw-sec-body">
                <div class="sw-sizes" role="group" aria-label="Size">
                    <button type="button" data-size="landscape" class="active"><i class="sw-shape" style="--w:30px;--h:17px"></i><span>Wide</span><small>16:9</small></button>
                    <button type="button" data-size="portrait"><i class="sw-shape" style="--w:17px;--h:30px"></i><span>Tall</span><small>9:16</small></button>
                    <button type="button" data-size="square"><i class="sw-shape" style="--w:24px;--h:24px"></i><span>Square</span><small>1:1</small></button>
                    <button type="button" data-size="custom"><i class="sw-shape sw-shape-dash" style="--w:26px;--h:20px"></i><span>Custom</span><small>W x H</small></button>
                </div>
                <div class="sw-custom d-none" id="custom-wrap">
                    <input id="f-w" class="form-control form-control-sm" type="number" min="256" max="4096" placeholder="Width" aria-label="Width in pixels"><span>x</span>
                    <input id="f-h" class="form-control form-control-sm" type="number" min="256" max="4096" placeholder="Height" aria-label="Height in pixels"><small>px</small>
                </div>
            </div>
        </details>

        <details class="sw-sec" data-sec="length" id="sec-length" open>
            <summary><span><x-icon name="film" /> Length</span><x-icon name="chevron-down" class="sw-chev" /></summary>
            <div class="sw-sec-body">
                <label class="form-label small" for="f-seconds">Seconds (5 to {{ $adMax }})</label>
                <input id="f-seconds" class="form-control form-control-sm" type="number" min="5" max="{{ $adMax }}" placeholder="5">
                <p class="sw-help">The longest ad video on your plan is {{ $adMax }} seconds.</p>
            </div>
        </details>

        <details class="sw-sec" data-sec="purpose" id="sec-purpose" open>
            <summary><span><x-icon name="image-plus" /> What is the flyer for?</span><x-icon name="chevron-down" class="sw-chev" /></summary>
            <div class="sw-sec-body"><div class="sw-pills" id="purpose-pills">
                @foreach ($purposes as $o)<button type="button" data-purpose="{{ $o }}">{{ $o }}</button>@endforeach
            </div></div>
        </details>

        <details class="sw-sec" data-sec="channel" id="sec-channel" open>
            <summary><span><x-icon name="pen-line" /> Where will you post it?</span><x-icon name="chevron-down" class="sw-chev" /></summary>
            <div class="sw-sec-body"><div class="sw-pills" id="channel-pills">
                @foreach ($channels as $k => $l)<button type="button" data-channel="{{ $k }}" class="{{ $k === 'instagram' ? 'active' : '' }}">{{ $l }}</button>@endforeach
            </div></div>
        </details>

        <details class="sw-sec" data-sec="site" id="sec-site" @if($site) open @endif>
            <summary><span><x-icon name="globe" /> Use one of my websites</span><x-icon name="chevron-down" class="sw-chev" /></summary>
            <div class="sw-sec-body">
                <p class="sw-help">Optional. The AI uses its real products, courses and prices.</p>
                <label class="form-label small" for="f-site">Website</label>
                <select id="f-site" class="form-select form-select-sm mb-2">
                    <option value="">None, just use what I typed</option>
                    @foreach ($sites as $s)<option value="{{ $s->id }}" @selected($site && $s->id === $site->id)>{{ $s->name }}</option>@endforeach
                </select>
                <div id="site-extra" class="d-none">
                    <label class="form-label small" for="f-product">Product <span class="text-body-secondary">(optional)</span></label>
                    <select id="f-product" class="form-select form-select-sm mb-2"></select>
                    <label class="form-label small" for="f-course">Course or digital product <span class="text-body-secondary">(optional)</span></label>
                    <select id="f-course" class="form-select form-select-sm mb-2"></select>
                    <div id="tray-product" class="d-none">
                        <div class="sw-help mb-1">Pictures of your choice. Click to use them.</div>
                        <div class="d-flex flex-wrap gap-2" data-grid></div>
                    </div>
                </div>
            </div>
        </details>

        <div class="sw-allow" aria-label="What is left on your plan">
            <div class="sw-allow-title">Left on your plan this month</div>
            <div class="sw-allow-row"><span><x-icon name="film" /> Ads videos</span><strong data-left="videos">{{ $credits['videos']['left'] }}</strong></div>
            <div class="sw-allow-row"><span><x-icon name="image-plus" /> Flyers and picture edits</span><strong data-left="flyers">{{ $credits['flyers']['left'] }}</strong></div>
            <div class="sw-allow-row"><span><x-icon name="sparkles" /> AI credits</span><strong data-left="ai">{{ $credits['ai']['left'] }}</strong></div>
        </div>

        <a class="sw-recorder" href="{{ route('app.studio.recorder', $site ? ['site' => $site->id] : []) }}">
            <span class="sw-tool-ico"><x-icon name="monitor" /></span>
            <span class="sw-tool-txt"><strong>Demo video recorder</strong><small>{{ ($features['demo'] ?? false) ? 'Record or upload up to '.$demoMax.' sec, then edit with AI' : 'Not included in your plan' }}</small></span>
        </a>
    </aside>

    {{-- ===== Right: results feed, options, prompt box ===== --}}
    <section class="sw-main" aria-label="Your creations">
        <div class="sw-canvas">
            <div class="sw-feed" id="sw-feed" aria-live="polite">
                <div class="sw-empty" id="sw-empty">
                    <svg class="sw-empty-art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="60" cy="60" r="38" stroke-dasharray="4 5"/><rect x="40" y="42" width="40" height="30" rx="5"/><circle cx="52" cy="53" r="4"/><path d="m42 70 12-11 9 8 7-6 8 9"/><path d="M92 18v14M85 25h14" /><path d="M24 88v10M19 93h10"/></svg>
                    <h2>Get started...</h2>
                    <p>Pick what to make on the left, or describe it in the box below. Everything you make stays here, and you can edit any of it.</p>
                    <div class="sw-ideas" id="sw-ideas"></div>
                </div>
            </div>
            <div class="sw-chips" id="sw-chips" aria-label="Your current options"></div>
        </div>

        <div class="sw-composer" id="sw-composer">
            <div class="sw-editbar d-none" id="sw-edit">
                <span class="sw-editbar-thumb" id="sw-edit-thumb"></span>
                <span class="sw-editbar-txt"><strong id="sw-edit-title">Editing</strong><small id="sw-edit-sub"></small></span>
                <button type="button" class="sw-iconbtn" id="sw-edit-cancel" title="Cancel edit" aria-label="Cancel edit"><x-icon name="x" /></button>
            </div>
            <textarea id="f-brief" class="sw-text" rows="2" maxlength="1500" aria-label="Describe what you want"></textarea>
            <div class="sw-bar">
                <div class="sw-bar-left" id="sw-pics">
                    <x-asset-field name="studio_inputs" kinds="image" :multiple="true" :max="6" button="Add pictures" />
                </div>
                <div class="sw-bar-right">
                    <span class="sw-credit" id="sw-credit" title="What is left on your plan for this"><x-icon name="layers" /><b id="sw-credit-n">0</b><span id="sw-credit-l">left</span></span>
                    <button type="button" class="sw-send" id="studio-send" aria-label="Make it"><x-icon name="arrow-up" /></button>
                </div>
            </div>
        </div>
        <div class="sw-hint" id="tool-hint"></div>
        <div class="sw-error d-none" id="gen-error" role="alert"></div>
    </section>
</div>

<div class="sw-lightbox d-none" id="sw-lightbox" role="dialog" aria-label="Picture preview"><img alt=""></div>
<div class="sw-toast d-none" id="sw-toast" role="status"></div>

@php
    $studioConfig = [
        'csrf' => csrf_token(),
        'createUrl' => route('app.studio.create', ['kind' => 'KINDTOKEN']),
        'adMax' => $adMax,
        'downloadUrl' => route('app.download', ['kind' => 'creation', 'id' => 'IDTOKEN']),
        'recorderUrl' => route('app.studio.recorder'),
        'deleteUrl' => route('app.studio.items.destroy', 'ITEMTOKEN'),
        'hubUrl' => route('app.studio'),
        'siteId' => $site?->id,
        'firstTool' => $firstOn['id'],
        'tools' => $tools,
        'items' => $items,
        'catalog' => $catalog,
        'credits' => $credits,
    ];
@endphp
@push('scripts')
<script>
window.PZ_STUDIO = {!! json_encode($studioConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
</script>
<script src="{{ $asset('js/pz-join.js') }}"></script>
<script src="{{ $asset('js/pz-studio.js') }}"></script>
@endpush
@endsection