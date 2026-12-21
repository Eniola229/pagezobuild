<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts.head')
    @if ($area === 'app')<link rel="stylesheet" href="{{ asset('css/pz-delight.css') }}?v=2">@endif
    <title>@yield('title', 'Overview') | {{ config('pagezo.name') }}</title>
</head>
<body>
<div class="wrapper">
    <x-sidebar :area="$area" />
    <div class="main">
        <x-topbar :area="$area" />
        <main class="content reveal-cards">
            <div class="container-fluid p-0">
                @if (session('impersonated_by'))
                <div class="alert alert-warning d-flex justify-content-between align-items-center"><span>You are signed in as {{ auth('web')->user()?->name }} (opened by {{ session('impersonated_by') }}).</span>
                    <form method="POST" action="{{ route('impersonate.exit') }}">@csrf<button class="btn btn-sm btn-outline-dark" type="submit">Exit</button></form></div>
                @endif
                @if ($area === 'app' && ! request()->routeIs('app.dashboard'))
                @php
                    // A small "what to do next" strip on every page, so nobody gets lost.
                    $pzNext = null;
                    try {
                        $mySites = \App\Models\Site::where('user_id', auth('web')->id())->get();
                        if ($mySites->isEmpty()) {
                            $pzNext = ['Next step: create your first website', 'It takes about two minutes.', route('app.sites.index').'#ai-start', 'Create a website'];
                        } elseif (! $mySites->contains(fn ($x) => $x->isPublished())) {
                            $pzNext = ['Next step: put your website online', 'Open it and press Publish.', route('app.sites.show', $mySites->first()), 'Open my website'];
                        }
                        if ($pzNext && rtrim(url()->current(), '/') === rtrim(strtok($pzNext[2], '#'), '/')) { $pzNext = null; }
                    } catch (\Throwable $e) { $pzNext = null; }
                @endphp
                @if ($pzNext)
                <div class="pz-strip"><x-mascot :size="46" /><div><strong>{{ $pzNext[0] }}</strong><span>{{ $pzNext[1] }}</span></div><a class="btn btn-primary btn-sm" href="{{ $pzNext[2] }}">{{ $pzNext[3] }} <x-icon name="arrow-right" /></a></div>
                @endif
                @endif
                <h1 class="h3 mb-3">@yield('heading', View::yieldContent('title'))</h1>
                <x-alerts />
                @yield('content')
            </div>
        </main>
        <footer class="footer reveal">
            <div class="container-fluid"><div class="row text-body-secondary"><div class="col-12 text-start">
                <p class="mb-0">&copy; {{ date('Y') }} {{ config('pagezo.name') }}</p>
            </div></div></div>
        </footer>
    </div>
</div>
@stack('scripts')
@if ($area === 'app')
@include('partials.notify-prompt')
@include('partials.asset-picker')
<script src="{{ asset('js/pz-notify.js') }}" defer></script>
<script src="{{ asset('js/pz-assets.js') }}" defer></script>
<script src="{{ asset('js/pz-delight.js') }}" defer></script>
@include('partials.support-widget')@include('partials.tracking')
@endif
</body>
</html>
