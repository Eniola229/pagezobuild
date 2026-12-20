{{ $site->name }}

{{ $bodyText }}

---
You are getting this because you signed up for updates from {{ $site->name }}.
@if ($unsubscribeUrl)
Unsubscribe: {{ $unsubscribeUrl }}
@endif
