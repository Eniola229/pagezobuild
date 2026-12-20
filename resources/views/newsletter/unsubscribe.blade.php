<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Unsubscribe - {{ \App\Support\Brand::name() }}</title>
<style>body{font-family:Arial,Helvetica,sans-serif;max-width:440px;margin:15vh auto;padding:0 16px;text-align:center;color:#0F172A}button{background:#FF6B5B;border:0;border-radius:999px;padding:12px 22px;font-weight:bold;cursor:pointer}</style>
</head>
<body>
@if ($done)
    <h1>You are unsubscribed</h1>
    <p>You will not get our newsletter again. Account and billing emails still arrive.</p>
    <p><a href="{{ url('/') }}">Back to {{ \App\Support\Brand::name() }}</a></p>
@else
    <h1>Unsubscribe?</h1>
    <p>Stop receiving newsletter emails from {{ \App\Support\Brand::name() }}.</p>
    <form method="POST" action="{{ request()->fullUrl() }}">@csrf<button type="submit">Unsubscribe</button></form>
@endif
</body>
</html>
