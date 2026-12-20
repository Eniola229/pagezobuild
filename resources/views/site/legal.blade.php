@extends('layouts.site')
@section('content')
<article class="pz-section pz-wrap"><div class="pz-prose"><h1 style="font-size:clamp(2rem,5vw,3rem)">{{ $doc->title }}</h1>{!! $html !!}</div></article>
@endsection
