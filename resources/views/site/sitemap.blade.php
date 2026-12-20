<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($urls as $u)
  <url><loc>{{ \App\Support\Hosts::primaryUrl($u['path']) }}</loc>@if ($u['mod'])<lastmod>{{ $u['mod']->toAtomString() }}</lastmod>@endif<changefreq>{{ $u['freq'] }}</changefreq><priority>{{ $u['prio'] }}</priority></url>
@endforeach
</urlset>
