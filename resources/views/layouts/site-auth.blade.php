@php $brand = \App\Support\Brand::name(); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') | {{ $brand }}</title>
<meta name="robots" content="noindex, follow"><meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ \App\Support\Brand::favicon() ?: 'data:,' }}">
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}"><link rel="stylesheet" href="{{ asset('css/marketing.css') }}">
<script>try{var t=localStorage.getItem('pz_theme');if(t==='light'||t==='dark'){document.documentElement.setAttribute('data-theme',t)}}catch(e){}</script>
</head>
<body>
<div class="pz-auth">
  <div class="pz-auth-form"><div class="pz-box">
    <p><a class="pz-logo-link" href="{{ route('home') }}"><x-brand /></a></p>
    <h1 style="font-size:2.2rem">@yield('title')</h1>
    @hasSection('lead')<p class="pz-lead" style="font-size:1.05rem">@yield('lead')</p>@endif
    @if (session('status'))<div class="pz-alert" role="status">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="pz-alert bad" role="alert">{{ session('error') }}</div>@endif
    @yield('content')
    @yield('below')
  </div></div>
  <div class="pz-auth-side"><x-media slot_key="auth.side_media" tint="2" label="" /></div>
</div>
<script src="{{ asset('js/marketing.js') }}" defer></script>
</body></html>
