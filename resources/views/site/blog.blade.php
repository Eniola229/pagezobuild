@extends('layouts.site')
@section('content')
<section class="pz-section pz-wrap"><div class="pz-center"><span class="pz-chip"><x-icon name="file-text" /> Blog</span><h1>News and tips</h1></div>
  @forelse ($posts as $post)@if ($loop->first)<div class="pz-grid-3" style="margin-top:32px">@endif @include('site.partials.post-card', ['post' => $post]) @if ($loop->last)</div>@endif
  @empty<p class="pz-center pz-lead" style="margin:32px auto">No posts yet. Check back soon.</p>@endforelse
  <div style="margin-top:28px">{{ $posts->links() }}</div></section>
@endsection
