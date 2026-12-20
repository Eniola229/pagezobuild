@extends('layouts.site')
@section('content')
<article class="pz-section pz-wrap"><div class="pz-prose"><p><a href="{{ route('help') }}">&larr; Help centre</a></p><h1 style="font-size:clamp(2rem,5vw,3rem)">{{ $a->title }}</h1>{!! $html !!}
  <p style="margin-top:2em">Still stuck? <a href="{{ route('contact') }}">Write to us</a>.</p></div></article>
@endsection
