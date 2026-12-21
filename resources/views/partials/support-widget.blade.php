{{-- Floating support button and panel for the user dashboard. Self-contained: includes its own CSS and JS.
     Any element with data-open-support opens the panel (add data-support-new to start on the new-chat form). --}}
@auth('web')
@once
@php
    $pzSupportCfg = [
        'csrf' => csrf_token(),
        'uploads' => app(\App\Services\SupportPoller::class)->uploadsEnabled(),
        'maxMb' => (int) (\App\Services\SupportPoller::MAX_BYTES / 1048576),
        'mimes' => array_keys(\App\Services\SupportPoller::MIMES),
        'categories' => \App\Models\SupportChat::CATEGORIES,
        'sites' => \App\Http\Controllers\App\PlatformSupportController::sitesFor(request()),
        'poll_ms' => 4000,
        'urls' => [
            'search' => route('app.support.search'),
            'summary' => route('app.support.summary'),
            'chats' => route('app.support.chats'),
            'store' => route('app.support.store'),
            'poll' => route('app.support.poll', ['chat' => '__ID__']),
            'send' => route('app.support.send', ['chat' => '__ID__']),
            'presign' => route('app.support.attachments.presign', ['chat' => '__ID__']),
            'complete' => route('app.support.attachments.complete', ['chat' => '__ID__']),
            'rate' => route('app.support.rate', ['chat' => '__ID__']),
            'reopen' => route('app.support.reopen', ['chat' => '__ID__']),
            'index' => route('app.support.index'),
        ],
    ];
@endphp
<link rel="stylesheet" href="{{ asset('css/support-widget.css') }}?v=2">
<div id="pz-support" class="pz-sup" data-config="{{ json_encode($pzSupportCfg) }}">
    <div class="pz-sup-tip" id="pz-sup-tip" hidden>Need a hand? Tap me!<button type="button" aria-label="Close">&times;</button></div>
    <button type="button" class="pz-sup-fab" id="pz-sup-fab" aria-label="Open support chat" aria-expanded="false" aria-controls="pz-sup-panel">
        <x-mascot :size="72" />
        <span class="pz-sup-badge" hidden aria-live="polite"></span>
    </button>

    <section class="pz-sup-panel" id="pz-sup-panel" role="dialog" aria-label="Support" hidden>
        <header class="pz-sup-head">
            <button type="button" class="pz-sup-iconbtn" data-sup-back aria-label="Go back" hidden><x-icon name="arrow-left" /></button>
            <span class="pz-sup-head-pip" aria-hidden="true"><x-mascot :size="34" /></span>
            <h2 data-sup-title>How can we help?</h2>
            <button type="button" class="pz-sup-iconbtn" data-sup-close aria-label="Close support"><x-icon name="x" /></button>
        </header>
        <div class="pz-sup-body">
            <div class="pz-sup-view is-active" data-view="home">
                <p class="pz-sup-lead">Hi, I am Pip! Search our help articles first. Most answers are quick to find.</p>
                <div class="pz-sup-search">
                    <x-icon name="search" />
                    <input type="search" class="form-control" data-sup-search placeholder="Search help articles" aria-label="Search help articles" autocomplete="off" maxlength="80">
                </div>
                <ul class="pz-sup-results" data-sup-results aria-live="polite"></ul>
                <div class="pz-sup-home-actions">
                    <button type="button" class="btn btn-primary w-100" data-sup-go="new"><x-icon name="message-circle" /> Chat with support</button>
                    <button type="button" class="btn btn-outline-secondary w-100" data-sup-go="list"><x-icon name="inbox" /> My chats <span class="pz-sup-count" data-sup-listcount hidden></span></button>
                    <a class="small text-center" href="{{ route('help') }}" target="_blank" rel="noopener">Browse all help articles</a>
                </div>
            </div>
            <div class="pz-sup-view" data-view="new"></div>
            <div class="pz-sup-view" data-view="list"></div>
            <div class="pz-sup-view" data-view="chat"></div>
        </div>
    </section>

    <div hidden>
        @foreach (['send', 'paperclip', 'x', 'check', 'circle-check', 'file-text', 'star', 'info', 'user-check', 'arrow-left', 'rotate-ccw', 'plus', 'message-circle'] as $pzIcon)
            <template data-icon="{{ $pzIcon }}"><x-icon :name="$pzIcon" /></template>
        @endforeach
    </div>
</div>
<script src="{{ asset('js/support-widget.js') }}" defer></script>
@endonce
@endauth
