@extends('layouts.site')
@section('content')
<article class="pz-section pz-wrap"><div class="pz-prose"><h1 style="font-size:clamp(2rem,5vw,3.2rem)">{{ $job->title }}</h1>
  <p style="color:var(--pz-muted)">{{ collect([$job->department, $job->location, $job->employment_type])->filter()->implode(' · ') }}@unless($job->is_open) (closed)@endunless</p>
  <h2>About the role</h2>{!! \App\Services\Legal::clean($job->description) !!}
  @if ($job->requirements)<h2>What we are looking for</h2>{!! \App\Services\Legal::clean($job->requirements) !!}@endif
  <h2>How to apply</h2>@if ($job->how_to_apply){!! \App\Services\Legal::clean($job->how_to_apply) !!}@else<p>Write to us through the <a href="{{ route('contact') }}">contact page</a> and mention the role.</p>@endif</div></article>
@endsection
