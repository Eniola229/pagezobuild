@extends('layouts.site')
@section('content')
<article class="pz-section pz-wrap"><div class="pz-prose"><span class="pz-date">{{ $post->published_at->format('F j, Y') }}</span><h1 style="font-size:clamp(2rem,5vw,3.2rem)">{{ $post->title }}</h1>
  @if ($post->author)<p style="color:var(--pz-muted)">By {{ $post->author }}</p>@endif
  <div>{!! \App\Services\Legal::clean($post->body) !!}</div><p><a href="{{ route('blog') }}">&larr; All posts</a></p></div></article>
@endsection
