@extends('mail.layouts.base')

@section('title', 'Your account is suspended')

@section('content')
  <h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;font-weight:bold;color:#0F172A">
    Your account is suspended
  </h1>

  <p style="margin:0 0 14px;font-size:15px;color:#0F172A">Hi {{ $name }},</p>

  <p style="margin:0 0 14px;font-size:15px;color:#0F172A">
    Your {{ config('pagezo.name') }} account has been suspended and your websites are
    currently offline. <strong>Nothing has been deleted.</strong>
  </p>

  @include('mail.partials.callout', [
    'label' => 'Reason',
    'text'  => $reason,
  ])

  <p style="margin:0 0 14px;font-size:15px;color:#0F172A">
    If you think this is a mistake, just reply to this mail or contact support —
    we'll take another look.
  </p>
@endsection