@props(['area'])
@php
    // The site the person is working on: the one in the URL, otherwise their most recent site.
    $currentSite = null;
    if ($area === 'app') {
        $routeSite = request()->route('site');
        $currentSite = $routeSite instanceof \App\Models\Site
            ? $routeSite
            : \App\Models\Site::where('user_id', auth()->id())->latest()->first();
    }

    $items = collect(config('menus.'.$area))->filter(function ($i) use ($currentSite) {
        // Site tools (and their header) need a site.
        if (! empty($i['site']) && ! $currentSite) { return false; }
        // Store, bookings and courses tools only appear for the site types that have that backend.
        if (! empty($i['cap']) && ! ($currentSite && $currentSite->supports($i['cap']))) { return false; }
        if (isset($i['header'])) { return true; }
        return ! isset($i['can']) || Gate::allows($i['can']);
    })->values();

    // Drop a header that has no visible item under it.
    $items = $items->filter(function ($i, $k) use ($items) {
        if (! isset($i['header'])) { return true; }
        $next = $items->get($k + 1);
        return $next && ! isset($next['header']);
    })->values();
@endphp
<nav id="sidebar" data-area="{{ $area }}" class="sidebar js-sidebar offcanvas-lg offcanvas-start" aria-label="Main menu">
    <div class="sidebar-content js-simplebar">
        <a class="sidebar-brand" href="{{ route($area === 'admin' ? 'admin.dashboard' : 'app.dashboard') }}"><x-brand :on="$area === 'app' ? 'auto' : 'dark'" /></a>
       @if ($area === 'app')<div class="sidebar-cta"><a class="btn btn-primary" href="{{ route('app.sites.index') }}#ai-start"><x-icon name="plus" /> New website</a></div>@endif
        <ul class="sidebar-nav">
            @foreach ($items as $item)
                @if (isset($item['header']))
                    <li class="sidebar-header">{{ $item['header'] }}</li>
                @else
                    <li class="sidebar-item {{ request()->routeIs(...$item['patterns']) ? 'active' : '' }}">
                        <a class="sidebar-link" href="{{ ! empty($item['site']) ? route($item['route'], $currentSite) : route($item['route']) }}"><x-icon :name="$item['icon']" /><span class="align-middle">{{ $item['label'] }}</span></a>
                    </li>
                @endif
            @endforeach
        </ul>
        @if ($area === 'app')
        <button type="button" class="pz-side-help" data-open-support><x-mascot :size="54" /><span><strong>Stuck? Ask Pip</strong><small>Tap here and we will help</small></span></button>
        @endif
    </div>
</nav>