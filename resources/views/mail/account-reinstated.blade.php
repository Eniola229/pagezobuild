@extends('mail.layouts.base')

@section('title', 'Your account is active again')

@section('content')
  <h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;font-weight:bold;color:#0F172A">
    Your account is active again
  </h1>

  <p style="margin:0 0 14px;font-size:15px;color:#0F172A">Hi {{ $name }},</p>

  <p style="margin:0 0 14px;font-size:15px;color:#0F172A">
    Good news — your {{ config('pagezo.name') }} account has been reactivated.
    You can log in as usual and pick up right where you left off.
  </p>

  @include('mail.partials.button', [
    'url'   => route('login'),
    'label' => 'Log in to your account',
  ])
@endsection