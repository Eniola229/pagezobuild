@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Branding')
@section('content')
@php $assets = \App\Models\MediaAsset::where('is_current', true)->where('slot', 'like', 'brand.%')->get()->keyBy('slot'); $s = fn ($k, $d = null) => \App\Models\Setting::get($k, $d); @endphp
@unless ($r2)<div class="alert alert-info">Logos are stored on Cloudflare R2 only. R2 is not connected yet: add the R2 lines to <code>.env</code> (see the README). Until a logo is uploaded, the site name shows as text.</div>@endunless
<div class="row">
 <div class="col-lg-6"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Name and text</h2></div><div class="card-body">
  <form method="POST" action="{{ route('admin.branding.update') }}" novalidate>@csrf @method('PUT')
   <x-field name="name" label="Site name" :value="$s('brand.name', config('pagezo.name'))" required />
   <x-field name="tagline" label="Tagline" :value="$s('brand.tagline', 'Build your website in minutes. No code.')" />
   <x-field name="support_email" label="Support email" type="email" :value="$s('brand.support_email')" hint="Contact form messages are sent here." />
   <x-field name="footer_text" label="Footer text" :value="$s('brand.footer_text')" />
   @php $soc = \App\Models\Setting::json('brand.socials'); @endphp
   @foreach (['x' => 'X', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'] as $k => $l)
     <div class="mb-3"><label class="form-label" for="soc-{{ $k }}">{{ $l }} link</label><input class="form-control" id="soc-{{ $k }}" name="socials[{{ $k }}]" value="{{ old('socials.'.$k, $soc[$k] ?? '') }}" placeholder="https://"></div>
   @endforeach
   <hr><h3 class="h6">Announcement bar (above the home page)</h3>
   <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="banner_on" name="banner_on" value="1" @checked(\App\Models\Setting::bool('brand.banner_on'))><label class="form-check-label" for="banner_on">Show it</label></div>
   <x-field name="banner_text" label="Text" :value="$s('brand.banner_text')" />
   <x-field name="banner_link" label="Link (optional)" :value="$s('brand.banner_link')" />
   <x-field name="banner_ends_at" label="Hide after (optional)" type="date" :value="$s('brand.banner_ends_at')" />
   <button class="btn btn-primary" type="submit">Save</button>
  </form></div></div></div>
 <div class="col-lg-6"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Logos and icons</h2></div><div class="card-body">
  @foreach ($slots as $key => [$label, $type, $size])
    <div class="mb-4"><strong>{{ $label }}</strong><div class="small text-body-secondary mb-2">{{ $size }}. {{ $type === 'logo' ? 'PNG, WebP or SVG, up to 2 MB.' : ($type === 'icon' ? 'PNG or SVG, up to 2 MB.' : 'JPG, PNG or WebP, up to 10 MB.') }}</div>
    @if ($r2)<x-upload :slot_key="$key" :accept="$type === 'logo' ? 'image/png,image/webp,image/svg+xml' : ($type === 'icon' ? 'image/png,image/svg+xml' : 'image/png,image/jpeg,image/webp')" :alt="$type === 'image'" :current="$assets[$key] ?? null" />@endif</div>
  @endforeach
 </div></div></div>
</div>
@endsection
@push('scripts')<script src="{{ asset('js/r2-upload.js') }}"></script>@endpush
