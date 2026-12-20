@php($vapid = (string) config('notifications.vapid_public'))
<li class="nav-item dropdown pz-bell" id="pz-bell" data-feed="{{ route('app.notifications.feed') }}" data-read-all="{{ route('app.notifications.read-all') }}"
    data-subscribe="{{ route('app.notifications.push.subscribe') }}" data-sw="{{ asset('sw.js') }}" data-vapid="{{ $vapid }}">
    <a class="nav-icon dropdown-toggle pz-bell-btn" href="#" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications" title="Notifications">
        <x-icon name="bell" />
        <span class="pz-bell-badge" data-badge hidden>0</span>
    </a>
    <span hidden data-bell-svg><x-icon name="bell" /></span>
    <div class="dropdown-menu dropdown-menu-end pz-n-menu">
        <div class="pz-n-head">
            <div class="pz-n-tabs">
                <a href="#" class="active" data-tab="all">All</a>
                <a href="#" data-tab="unread">Unread (<span data-unread-count>0</span>)</a>
            </div>
            <a href="#" class="pz-n-mark" data-mark-all>Mark all as read</a>
        </div>
        <div class="pz-n-list" data-list></div>
        <div class="pz-n-empty" data-empty>
            <svg viewBox="0 0 120 90" width="120" height="90" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="12" y="10" width="72" height="44" rx="8" stroke-dasharray="5 4"/><rect x="24" y="22" width="72" height="44" rx="8"/><rect x="32" y="30" width="20" height="16" rx="3"/><path d="M60 34h28M60 44h20"/><path d="M80 58l16 10-8 2-4 7z"/></svg>
            <strong>You don't have any notifications</strong>
            <span>Any updates will show up here</span>
        </div>
        <div class="pz-n-foot"><a href="{{ route('app.notifications') }}">See all notifications</a></div>
    </div>
</li>
