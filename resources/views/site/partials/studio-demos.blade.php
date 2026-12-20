@php
    $demos = [
        ['studio.demo_creator', 'AI video creator', 'Pick a product and watch the studio turn it into a video ad.'],
        ['studio.demo_recorder', 'Demo recorder', 'Record your screen to show customers how your product or course works.'],
    ];
    $demos = array_values(array_filter(array_map(fn ($d) => [...$d, \App\Support\Media::get($d[0])], $demos), fn ($d) => $d[3]));
@endphp
@if (count($demos))
<div class="pz-demos" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin-bottom:28px">
  @foreach ($demos as [$key, $title, $text, $m])
    <figure class="pz-card" style="margin:0;padding:0;overflow:hidden">
      @if ($m['kind'] === 'video')
        <video controls playsinline preload="metadata" style="display:block;width:100%;aspect-ratio:16/9;background:#0f172a" @if($m['poster']) poster="{{ $m['poster'] }}" @endif src="{{ $m['url'] }}" aria-label="{{ $title }} demo"></video>
      @else
        <img src="{{ $m['url'] }}" alt="{{ $m['alt'] ?: $title }}" loading="lazy" decoding="async" style="display:block;width:100%;aspect-ratio:16/9;object-fit:cover">
      @endif
      <figcaption style="padding:16px 20px"><strong>{{ $title }}</strong><p style="margin:6px 0 0">{{ $text }}</p></figcaption>
    </figure>
  @endforeach
</div>
@endif
