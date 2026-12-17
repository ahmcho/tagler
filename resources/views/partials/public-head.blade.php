{{-- The search, sharing and language tags of a public page. `$props` is the page prop, or null. The theme's
     cms_head() renders it. --}}
@php($seo = $props['seo'] ?? null)
@if (! $props || ! $seo)
    <title>{{ __('pages.public.not_found_title') }}</title>
@else
    <title>{{ $seo['title'] }}</title>
    @foreach ($seo['verification'] ?? [] as $name => $content)
        <meta name="{{ $name }}" content="{{ $content }}">
    @endforeach
    @if ($seo['description'])
        <meta name="description" content="{{ $seo['description'] }}">
    @endif
    @if ($seo['keywords'] ?? null)
        <meta name="keywords" content="{{ $seo['keywords'] }}">
    @endif
    @if ($seo['robots'])
        <meta name="robots" content="{{ $seo['robots'] }}">
    @endif
    <meta property="og:type" content="{{ $seo['og_type'] }}">
    @if ($props['og_locale'] ?? null)
        <meta property="og:locale" content="{{ $props['og_locale'] }}">
    @endif
    @if ($seo['site_name'])
        <meta property="og:site_name" content="{{ $seo['site_name'] }}">
    @endif
    <meta property="og:title" content="{{ $seo['og_title'] }}">
    @if ($seo['og_description'])
        <meta property="og:description" content="{{ $seo['og_description'] }}">
    @endif
    @if ($seo['og_image'])
        <meta property="og:image" content="{{ $seo['og_image']['url'] }}">
        <meta property="og:image:alt" content="{{ $seo['og_image']['alt'] }}">
        @if ($seo['og_image']['width'] && $seo['og_image']['height'])
            <meta property="og:image:width" content="{{ $seo['og_image']['width'] }}">
            <meta property="og:image:height" content="{{ $seo['og_image']['height'] }}">
        @endif
    @endif
    <meta name="twitter:card" content="{{ $seo['twitter_card'] }}">
    <meta name="twitter:title" content="{{ $seo['twitter_title'] }}">
    @if ($seo['twitter_description'])
        <meta name="twitter:description" content="{{ $seo['twitter_description'] }}">
    @endif
    @if ($seo['twitter_image'])
        <meta name="twitter:image" content="{{ $seo['twitter_image'] }}">
    @endif
    @if ($seo['twitter_site'])
        <meta name="twitter:site" content="{{ $seo['twitter_site'] }}">
    @endif
    @if ($props['canonical_url'] ?? null)
        <link rel="canonical" href="{{ $props['canonical_url'] }}">
        <meta property="og:url" content="{{ $props['canonical_url'] }}">
    @endif
    @foreach ($props['alternates'] ?? [] as $alternate)
        <link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['url'] }}">
    @endforeach
    @if ($props['feed'] ?? null)
        <link rel="alternate" type="application/rss+xml" title="{{ $props['feed']['title'] }}" href="{{ $props['feed']['url'] }}">
    @endif
    @if ($article = $props['article'] ?? null)
        <meta property="article:published_time" content="{{ $article['published_time'] }}">
        @if ($article['modified_time'])
            <meta property="article:modified_time" content="{{ $article['modified_time'] }}">
        @endif
        @if ($article['author'])
            <meta property="article:author" content="{{ $article['author'] }}">
        @endif
        @if ($article['section'])
            <meta property="article:section" content="{{ $article['section'] }}">
        @endif
        @foreach ($article['tags'] as $tag)
            <meta property="article:tag" content="{{ $tag }}">
        @endforeach
    @endif
    @if ($props['json_ld'] ?? null)
        <script type="application/ld+json">@json($props['json_ld'])</script>
    @endif
@endif
