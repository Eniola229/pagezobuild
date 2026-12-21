@extends('mail.site.layout')

@section('preheader')
@if ($preheader)
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">{{ $preheader }}</div>
@endif
@endsection

@section('body')
  {!! $bodyHtml !!}
@endsection

@section('footer')
  <div style="margin-bottom:8px">You are getting this because you signed up for updates from {{ $site->name }}.
  @if ($unsubscribeUrl)
    <a href="{{ $unsubscribeUrl }}" style="color:inherit">Unsubscribe</a>
  @endif
  </div>
@endsection
