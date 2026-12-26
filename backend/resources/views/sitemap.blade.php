@use('App\Support\PageShell')
{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($pages as $page)
@foreach (config('site.locales') as $locale)
<url>
<loc>{{ PageShell::url("/$locale{$page['path']}") }}</loc>
@foreach (config('site.locales') as $other)
<xhtml:link rel="alternate" hreflang="{{ $other }}" href="{{ PageShell::url("/$other{$page['path']}") }}"/>
@endforeach
@if ($page['updated'])
<lastmod>{{ $page['updated'] }}</lastmod>
@endif
</url>
@endforeach
@endforeach
</urlset>
