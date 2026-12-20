@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Notifications')
@section('heading', 'Notifications')

@section('content')
<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <ul class="nav nav-pills">
                <li class="nav-item"><a class="nav-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('app.notifications') }}">All</a></li>
                <li class="nav-item"><a class="nav-link {{ $tab === 'unread' ? 'active' : '' }}" href="{{ route('app.notifications', ['tab' => 'unread']) }}">Unread ({{ $unread }})</a></li>
            </ul>
            @if ($unread > 0)
                <form method="POST" action="{{ route('app.notifications.read-all') }}">@csrf<button class="btn btn-outline-secondary btn-sm" type="submit">Mark all as read</button></form>
            @endif
        </div>

        <div class="pz-n-page">
            @forelse ($items as $n)
                <a class="pz-n-item {{ $n->read_at ? '' : 'is-unread' }}" href="{{ $n->goUrl() }}">
                    <span class="pz-n-ico"><x-icon name="{{ $n->icon ?: 'bell' }}" /></span>
                    <span class="pz-n-txt"><strong>{{ $n->title }}</strong><span style="-webkit-line-clamp:3">{{ $n->body }}</span><em>{{ $n->created_at?->diffForHumans() }}</em></span>
                </a>
            @empty
                <x-empty icon="bell" title="You don't have any notifications" text="Any updates will show up here." />
            @endforelse
        </div>
        <div class="mt-3">{{ $items->links() }}</div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">How you hear from us</h2>
                <p class="text-body-secondary small">We tell you about sales, bookings, orders, your plan and quick ideas to grow. You get each message in the bell, by email and in your browser.</p>
                <form method="POST" action="{{ route('app.notifications.settings') }}">
                    @csrf
                    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="n-email" name="notify_email" value="1" @checked(auth()->user()->notify_email)><label class="form-check-label" for="n-email">Email me</label></div>
                    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="n-browser" name="notify_browser" value="1" @checked(auth()->user()->notify_browser)><label class="form-check-label" for="n-browser">Browser notifications</label></div>
                    <button class="btn btn-primary btn-sm" type="submit">Save</button>
                </form>
                <hr>
                <button type="button" class="btn btn-outline-primary w-100" data-enable-push>Turn on browser notifications</button>
                <div class="form-text mt-2">
                    @if ($pushCount > 0) {{ $pushCount }} browser(s) connected. @endif
                    @if (! $pushReady) Pop-ups show while this site is open. Closed-browser alerts start once the site owner finishes the push setup. @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
