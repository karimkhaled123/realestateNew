@use('App\Support\PageShell')
<title>{{ $page['title'] }} | {{ config('app.name') }}</title>
@if (! $page['index'])
<meta name="robots" content="noindex">
@endif
@if ($page['description'])
<meta name="description" content="{{ $page['description'] }}">
<meta property="og:description" content="{{ $page['description'] }}">
@endif
<meta property="og:title" content="{{ $page['title'] }}">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="{{ $locale === 'ar' ? 'ar_LB' : 'en_US' }}">
@if ($page['path'] !== null)
<meta property="og:url" content="{{ PageShell::url("/$locale{$page['path']}") }}">
<link rel="canonical" href="{{ PageShell::url("/$locale{$page['path']}") }}">
@foreach (config('site.locales') as $other)
<link rel="alternate" hreflang="{{ $other }}" href="{{ PageShell::url("/$other{$page['path']}") }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ PageShell::url("/en{$page['path']}") }}">
@endif
@if ($page['structured'])
{{-- JSON_HEX_TAG keeps a shop name from closing the script element. --}}
<script type="application/ld+json">{!! json_encode($page['structured'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>
@endif
