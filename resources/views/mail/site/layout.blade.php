@php($t = \App\Services\Sites\SellerMailer::theme($site))
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $site->name }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $t['color_band'] }};font-family:{{ $t['font_body'] }};color:{{ $t['color_text'] }};line-height:1.6">
@yield('preheader')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $t['color_band'] }};padding:28px 12px">
  <tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:{{ $t['color_card'] }};border:1px solid {{ $t['color_line'] }};border-radius:{{ $t['radius'] }};overflow:hidden">
      <tr><td style="padding:20px 32px;background:{{ $t['color_bg'] }};border-bottom:3px solid {{ $t['color_accent'] }}">
        <a href="{{ $site->publicUrl() }}" style="font-family:{{ $t['font_heading'] }};font-size:20px;font-weight:bold;color:{{ $t['color_heading'] }};text-decoration:none">{{ $site->name }}</a>
      </td></tr>
      <tr><td style="padding:26px 32px;font-size:15px;color:{{ $t['color_text'] }}">@yield('body')</td></tr>
      <tr><td style="padding:22px 32px;background:{{ $t['color_footer'] }};color:{{ $t['color_footer_text'] }};font-size:12px">
        @yield('footer')
        <div><a href="{{ $site->publicUrl() }}" style="color:{{ $t['color_footer_text'] }}">Visit {{ $site->name }}</a></div>
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
