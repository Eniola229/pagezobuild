@php
  $tm = app(\App\Services\Tracking\TrackingManager::class);
  $consent = \App\Support\Consent::marketing();
  $queued = session()->pull('track_events', []);
  $cfg = config('tracking.services');
@endphp
@if ($consent)
<script>
@if ($tm->serviceOn('meta'))
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', @json($cfg['meta']['pixel_id']));
@if ($tm->eventOn('meta', 'page_view'))fbq('track', 'PageView');@endif
@endif
@if ($tm->serviceOn('tiktok'))
!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load(@json($cfg['tiktok']['pixel_id']));@if ($tm->eventOn('tiktok', 'page_view'))ttq.page();@endif}(window,document,'ttq');
@endif
@if ($tm->serviceOn('x'))
!function(e,t,n,s,u,a){e.twq||(s=e.twq=function(){s.exe?s.exe.apply(s,arguments):s.queue.push(arguments)},s.version='1.1',s.queue=[],u=t.createElement(n),u.async=!0,u.src='https://static.ads-twitter.com/uwt.js',a=t.getElementsByTagName(n)[0],a.parentNode.insertBefore(u,a))}(window,document,'script');
twq('config', @json($cfg['x']['pixel_id']));
@endif
@foreach ($queued as $q)
  @php $props = array_filter(['value' => $q['value'], 'currency' => $q['currency']], fn ($v) => $v !== null); @endphp
  @if ($tm->serviceOn('meta') && $tm->eventOn('meta', $q['event']) && ($n = $tm->eventName('meta', $q['event'])))
    fbq('track', @json($n), @json((object) $props), {eventID: @json($q['id'])});
  @endif
  @if ($tm->serviceOn('tiktok') && $tm->eventOn('tiktok', $q['event']) && ($n = $tm->eventName('tiktok', $q['event'])))
    ttq.track(@json($n), @json((object) $props), {event_id: @json($q['id'])});
  @endif
  @if ($tm->serviceOn('x') && $tm->eventOn('x', $q['event']) && ($n = $tm->eventName('x', $q['event'])))
    twq('event', @json('tw-'.$cfg['x']['pixel_id'].'-'.$n), @json((object) ($props + ['conversion_id' => $q['id']])));
  @endif
@endforeach
</script>
@endif
