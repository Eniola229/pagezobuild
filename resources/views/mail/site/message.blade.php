@extends('mail.site.layout')
@php($t = \App\Services\Sites\SellerMailer::theme($site))

@section('body')
  <h1 style="margin:0 0 14px;font-family:{{ $t['font_heading'] }};font-size:21px;line-height:1.3;color:{{ $t['color_heading'] }}">{{ $subject }}</h1>
  <p style="margin:0 0 14px">{{ $intro }}</p>
  <div style="margin:0 0 18px;padding:14px 16px;background:{{ $t['color_band'] }};border-radius:{{ $t['radius'] }};word-break:break-word">{!! nl2br(e($bodyText)) !!}</div>
  @if ($ctaUrl)
    <a href="{{ $ctaUrl }}" style="display:inline-block;padding:12px 22px;background:{{ $t['color_accent'] }};color:{{ $t['color_accent_text'] }};border-radius:{{ $t['radius'] }};font-weight:bold;text-decoration:none">{{ $ctaLabel ?: 'Open' }}</a>
  @endif
@endsection
