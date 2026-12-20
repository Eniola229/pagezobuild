@extends('mail.layouts.base')

@section('title', $heading ?? config('pagezo.name'))

@section('content')
  @if (!empty($heading))
    <h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;font-weight:bold;color:#0F172A">
      {{ $heading }}
    </h1>
  @endif

  <p style="margin:0 0 14px;font-size:15px;color:#0F172A">{{ $intro }}</p>

  <pre style="margin:0 0 14px;padding:14px 16px;background:#F7F8FB;border-radius:10px;font-family:Menlo,Consolas,monospace;font-size:13px;line-height:1.55;color:#0F172A;white-space:pre-wrap;word-break:break-word">{{ $bodyText }}</pre>

  @if ($ctaUrl)
    @include('mail.partials.button', [
      'url'   => $ctaUrl,
      'label' => $ctaLabel ?? 'Open',
    ])
  @endif
@endsection