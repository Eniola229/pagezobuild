@extends('layouts.site')
@section('content')
<section class="pz-section pz-wrap"><div class="pz-center"><span class="pz-chip"><x-icon name="circle-help" /> Help centre</span><h1>How can we help?</h1>
  <form class="pz-search" method="GET" action="{{ route('help') }}" role="search"><input class="pz-input" type="search" name="q" value="{{ $q }}" placeholder="Search the guides" aria-label="Search"><button class="pz-btn pz-btn-primary" type="submit">Search</button></form></div>
  <div class="pz-prose" style="margin-top:36px">
  @forelse ($articles as $cat => $items)<h2>{{ $cat }}</h2><ul>@foreach ($items as $a)<li><a href="{{ route('help.article', $a->slug) }}">{{ $a->title }}</a></li>@endforeach</ul>
  @empty<p class="pz-center">Nothing matched. Try other words, or <a href="{{ route('contact') }}">write to us</a>.</p>@endforelse</div></section>
@endsection
