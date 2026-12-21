@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Overview')
@section('heading', 'Hello, '.\Illuminate\Support\Str::of(auth('web')->user()->name)->before(' ').'. Here is what to do next.')
@section('content')

@if ($stats['sites'] === 0)
<div class="pz-next"><x-mascot :size="96" mood="wave" class="pz-next-pip" />
    <div>
        <div class="pz-next-eyebrow">Your next step</div>
        <h2>Create your first website</h2>
        <p>Pick a ready-made design, or tell the AI what you do and it builds the first version for you. It takes about two minutes, and you can change everything later.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('app.sites.index') }}#new-site">Create a website <x-icon name="arrow-right" /></a>
</div>
@else

@php
    $main = $sites->firstWhere(fn ($x) => $x->isPublished()) ?? $sites->first();
    $sells = $main ? ! $main->hasBackend() || ($business['products'] + $business['courses'] + $business['services']) > 0 : false;
    $mailed = $sites->isNotEmpty() && \App\Models\SiteNewsletterCampaign::whereIn('site_id', $sites->pluck('id'))->exists();
    $sellRoute = $main ? ($main->supports('store') ? route('app.sites.products', $main) : ($main->supports('courses') ? route('app.sites.courses', $main) : ($main->supports('bookings') ? route('app.sites.bookings', $main) : route('app.sites.show', $main)))) : '#';
    $steps = [
        ['Create a website', 'plus', $stats['sites'] > 0, route('app.sites.index').'#new-site', 'Create your first website', 'Pick a design, or just tell the AI what you do. It takes about two minutes.', 'Create a website'],
        ['Build your pages', 'pencil', $stats['published'] > 0 || $stats['pages'] > 1, $main ? route('app.sites.show', $main) : '#', 'Make the pages say what you want', 'Open your website and change the words, pictures and colours. Ask the AI if you want it to do it for you.', 'Edit my website'],
        ['Publish', 'power', $stats['published'] > 0, $main ? route('app.sites.show', $main) : '#', 'Put your website online', 'Press Publish and anyone in the world can open it. You can change it any time.', 'Publish my website'],
        ['Add what you sell', 'package', $sells, $sellRoute, 'Add what people can buy or book', 'Add a product, a course or a service so visitors have something to say yes to.', 'Add it now'],
        ['Promote', 'megaphone', $studio['total'] > 0, route('app.studio'), 'Tell people about it', 'Make an ad video, a flyer or a caption in a chat. Just say what you want.', 'Open Marketing Studio'],
        ['Email your people', 'mail', $mailed, $main ? route('app.sites.newsletter', $main) : '#', 'Bring visitors back', 'Send a newsletter to the people who signed up on your website.', 'Write a newsletter'],
    ];
    $cur = collect($steps)->search(fn ($st) => ! $st[2]);
@endphp
<ol class="pz-stepper" aria-label="Your progress">
    @foreach ($steps as $i => $st)
        <li class="{{ $st[2] ? 'done' : ($cur === $i ? 'current' : '') }}">
            <a href="{{ $st[3] }}"><span class="dot"><x-icon :name="$st[2] ? 'check' : $st[1]" /></span><span>{{ $st[0] }}</span></a>
        </li>
    @endforeach
</ol>
@if ($cur !== false)
<div class="pz-next"><x-mascot :size="96" mood="wave" class="pz-next-pip" />
    <div>
        <div class="pz-next-eyebrow">Your next step</div>
        <h2>{{ $steps[$cur][4] }}</h2>
        <p>{{ $steps[$cur][5] }}</p>
    </div>
    <a class="btn btn-primary" href="{{ $steps[$cur][3] }}">{{ $steps[$cur][6] }} <x-icon name="arrow-right" /></a>
</div>
@else
<div class="pz-next" data-pz-confetti="allset"><x-mascot :size="96" mood="wave" class="pz-next-pip" />
    <div><div class="pz-next-eyebrow">All set</div><h2>You are doing everything right.</h2><p>Keep your visitors coming back: make a new ad in the studio, or send them a newsletter.</p></div>
    <a class="btn btn-primary" href="{{ route('app.studio') }}">Open Marketing Studio <x-icon name="arrow-right" /></a>
</div>
@endif

<div class="pz-quick" aria-label="Things you can do now">
    <a href="{{ $main ? route('app.sites.show', $main) : '#' }}"><x-icon name="pencil" /><strong>Edit my website</strong><span>Change words, pictures and colours</span></a>
    <a href="{{ $sellRoute }}"><x-icon name="package" /><strong>Add something to sell</strong><span>A product, a course or a service</span></a>
    <a href="{{ route('app.studio') }}"><x-icon name="megaphone" /><strong>Make an ad</strong><span>Videos, flyers and captions with AI</span></a>
    <a href="{{ $main ? route('app.sites.newsletter', $main) : '#' }}"><x-icon name="mail" /><strong>Email my people</strong><span>Send a newsletter</span></a>
</div>

<div class="row">
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body">
        <div class="text-body-secondary">Websites</div>
        <div class="h3 mt-1 mb-0" data-countup>{{ number_format($stats['sites']) }}</div>
        <div class="small text-body-secondary">{{ number_format($stats['pages']) }} {{ \Illuminate\Support\Str::plural('page', $stats['pages']) }} in total</div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body">
        <div class="text-body-secondary">Published</div>
        <div class="h3 mt-1 mb-0" data-countup>{{ number_format($stats['published']) }}</div>
        <div class="small text-body-secondary">{{ number_format($stats['drafts']) }} still {{ $stats['drafts'] === 1 ? 'a draft' : 'drafts' }}</div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body">
        <div class="text-body-secondary">Studio creations</div>
        <div class="h3 mt-1 mb-0" data-countup>{{ number_format($studio['total']) }}</div>
        <div class="small text-body-secondary">{{ $studio['videos'] }} {{ \Illuminate\Support\Str::plural('video', $studio['videos']) }}, {{ $studio['flyers'] }} {{ \Illuminate\Support\Str::plural('flyer', $studio['flyers']) }}, {{ $studio['copy'] }} ad {{ $studio['copy'] === 1 ? 'copy' : 'copies' }}</div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body">
        <div class="text-body-secondary">AI credits left</div>
        <div class="h3 mt-1 mb-0" data-countup>{{ number_format($credits['credits']['remaining']) }}</div>
        <div class="small text-body-secondary">of {{ number_format($credits['credits']['limit']) }} this month</div>
    </div></div></div>
</div>

<div class="row">
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-body-secondary">Products</div><div class="h4 mt-1 mb-0" data-countup>{{ number_format($business['products']) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-body-secondary">Courses / Digital products</div><div class="h4 mt-1 mb-0" data-countup>{{ number_format($business['courses']) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-body-secondary">Booking services</div><div class="h4 mt-1 mb-0" data-countup>{{ number_format($business['services']) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="text-body-secondary">Orders and bookings</div><div class="h4 mt-1 mb-0" data-countup>{{ number_format($business['orders'] + $business['bookings']) }}</div></div></div></div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h5 mb-0">Your websites</h2>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.studio') }}"><x-icon name="sparkles" /> Marketing Studio</a>
            <a class="btn btn-primary btn-sm" href="{{ route('app.sites.index') }}#new-site"><x-icon name="plus" /> New website</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Name</th><th>Type</th><th>Status</th><th>Pages</th><th></th></tr></thead>
            <tbody>
            @foreach ($sites->take(6) as $s)
                <tr>
                    <td><a href="{{ route('app.sites.show', $s) }}">{{ $s->name }}</a></td>
                    <td class="text-body-secondary">{{ $s->kindLabel() }}</td>
                    <td><span class="badge {{ $s->isPublished() ? 'bg-success' : 'bg-secondary' }}">{{ $s->isPublished() ? 'Live' : 'Draft' }}</span></td>
                    <td>{{ $s->pages_count }}</td>
                    <td class="text-end"><a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $s) }}">Open</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if ($sites->count() > 6)<div class="card-footer"><a href="{{ route('app.sites.index') }}">See all {{ $sites->count() }} websites</a></div>@endif
</div>
@endif
@endsection
