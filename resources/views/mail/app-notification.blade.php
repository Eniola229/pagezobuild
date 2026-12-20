@extends('mail.layouts.base')

@section('title', $heading)

@section('content')
  <h1 style="margin:0 0 12px;font-size:22px;line-height:1.3;font-weight:bold;color:#0F172A">{{ $heading }}</h1>
  <p style="margin:0 0 16px;font-size:16px;color:#0F172A">{{ $bodyText }}</p>
  @include('mail.partials.button', ['url' => $buttonUrl, 'label' => $buttonLabel])
@endsection

@section('footer')
  You get these because you have a {{ \App\Support\Brand::name() }} account.
  <a href="{{ $unsubscribeUrl }}" style="color:#6B7280">Turn off these emails</a>
@endsection
