@extends('layouts.site')
@section('content')
<section class="pz-section pz-wrap"><div class="pz-center"><span class="pz-chip"><x-icon name="briefcase" /> Careers</span><h1>Work with us</h1></div>
  <div class="pz-prose" style="margin-top:28px">
  @forelse ($jobs as $job)<a class="pz-card" style="display:block;margin-bottom:14px;text-decoration:none;color:inherit" href="{{ route('careers.show', $job->slug) }}"><h3>{{ $job->title }}</h3><span style="color:var(--pz-muted)">{{ collect([$job->department, $job->location, $job->employment_type])->filter()->implode(' · ') }}</span></a>
  @empty<p class="pz-center">There are no open roles right now. You can still write to us on the <a href="{{ route('contact') }}">contact page</a>.</p>@endforelse</div></section>
@endsection
