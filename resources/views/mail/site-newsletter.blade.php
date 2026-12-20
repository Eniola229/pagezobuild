<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $site->name }}</title>
</head>
<body style="margin:0;padding:0;background:#F1F3F7;font-family:Arial,Helvetica,sans-serif;color:#0F172A;line-height:1.6">
@if ($preheader)
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">{{ $preheader }}</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F1F3F7;padding:28px 12px">
  <tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border-radius:14px;overflow:hidden;border:1px solid #E4E7EE">
      <tr><td style="padding:22px 32px 0 32px;font-size:15px;font-weight:bold;color:#0F172A">{{ $site->name }}</td></tr>
      <tr><td style="padding:16px 32px 8px 32px;font-size:15px;color:#0F172A">{!! $bodyHtml !!}</td></tr>
      <tr><td style="padding:20px 32px 26px 32px;border-top:1px solid #EEF0F5;font-size:12px;color:#6B7280;line-height:1.6">
        You are getting this because you signed up for updates from {{ $site->name }}.
        @if ($unsubscribeUrl)
          <a href="{{ $unsubscribeUrl }}" style="color:#6B7280;text-decoration:underline">Unsubscribe</a>
        @endif
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
