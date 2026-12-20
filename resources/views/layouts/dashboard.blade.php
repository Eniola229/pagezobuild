<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts.head')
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
@include('partials.support-widget')@include('partials.tracking')
@endif
</body>
</html>
