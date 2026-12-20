<a class="pz-post" href="{{ route('blog.post', $post->slug) }}">
  @if ($post->cover_key && config('r2.public_url'))<img class="pz-media" src="{{ config('r2.public_url').'/'.$post->cover_key }}" alt="" loading="lazy">@else<x-media slot_key="blog.default_cover" tint="2" />@endif
  <div><span class="pz-date">{{ $post->published_at->format('F j, Y') }}</span><h3>{{ $post->title }}</h3><p style="color:var(--pz-muted);margin:0">{{ $post->excerpt }}</p></div>
</a>
