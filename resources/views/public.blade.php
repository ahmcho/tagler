<!DOCTYPE html>
<html lang="{{ $page['props']['page']['locale'] ?? str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Public pages load only public.tsx. No admin stylesheet, font or theme script is loaded here. --}}
        @viteReactRefresh
        @vite(['resources/js/public.tsx'])

        {{-- Search and sharing tags for public pages. The client Head keeps these in step with the same keys. --}}
        <x-inertia::head>
            @php($props = $page['props']['page'] ?? null)
            @php($seo = $props['seo'] ?? null)
            @if (! $props || ! $seo)
                <title data-inertia="">{{ __('pages.public.not_found_title') }}</title>
            @else
                <title data-inertia="">{{ $seo['title'] }}</title>
                @foreach ($seo['verification'] ?? [] as $name => $content)
                    <meta name="{{ $name }}" content="{{ $content }}">
                @endforeach
                @if ($seo['description'])
                    <meta name="description" content="{{ $seo['description'] }}" data-inertia="description">
                @endif
                @if ($seo['keywords'] ?? null)
                    <meta name="keywords" content="{{ $seo['keywords'] }}" data-inertia="keywords">
                @endif
                @if ($seo['robots'])
                    <meta name="robots" content="{{ $seo['robots'] }}" data-inertia="robots">
                @endif
                <meta property="og:type" content="{{ $seo['og_type'] }}" data-inertia="og:type">
                @if ($props['og_locale'] ?? null)
                    <meta property="og:locale" content="{{ $props['og_locale'] }}" data-inertia="og:locale">
                @endif
                @if ($seo['site_name'])
                    <meta property="og:site_name" content="{{ $seo['site_name'] }}" data-inertia="og:site_name">
                @endif
                <meta property="og:title" content="{{ $seo['og_title'] }}" data-inertia="og:title">
                @if ($seo['og_description'])
                    <meta property="og:description" content="{{ $seo['og_description'] }}" data-inertia="og:description">
                @endif
                @if ($seo['og_image'])
                    <meta property="og:image" content="{{ $seo['og_image']['url'] }}" data-inertia="og:image">
                    <meta property="og:image:alt" content="{{ $seo['og_image']['alt'] }}" data-inertia="og:image:alt">
                    @if ($seo['og_image']['width'] && $seo['og_image']['height'])
                        <meta property="og:image:width" content="{{ $seo['og_image']['width'] }}" data-inertia="og:image:width">
                        <meta property="og:image:height" content="{{ $seo['og_image']['height'] }}" data-inertia="og:image:height">
                    @endif
                @endif
                <meta name="twitter:card" content="{{ $seo['twitter_card'] }}" data-inertia="twitter:card">
                <meta name="twitter:title" content="{{ $seo['twitter_title'] }}" data-inertia="twitter:title">
                @if ($seo['twitter_description'])
                    <meta name="twitter:description" content="{{ $seo['twitter_description'] }}" data-inertia="twitter:description">
                @endif
                @if ($seo['twitter_image'])
                    <meta name="twitter:image" content="{{ $seo['twitter_image'] }}" data-inertia="twitter:image">
                @endif
                @if ($seo['twitter_site'])
                    <meta name="twitter:site" content="{{ $seo['twitter_site'] }}" data-inertia="twitter:site">
                @endif
                @if ($props['canonical_url'] ?? null)
                    <link rel="canonical" href="{{ $props['canonical_url'] }}" data-inertia="canonical">
                    <meta property="og:url" content="{{ $props['canonical_url'] }}" data-inertia="og:url">
                @endif
                @foreach ($props['alternates'] ?? [] as $alternate)
                    <link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['url'] }}" data-inertia="alternate:{{ $alternate['hreflang'] }}">
                @endforeach
                @if ($props['feed'] ?? null)
                    <link rel="alternate" type="application/rss+xml" title="{{ $props['feed']['title'] }}" href="{{ $props['feed']['url'] }}" data-inertia="feed">
                @endif
                @if ($article = $props['article'] ?? null)
                    <meta property="article:published_time" content="{{ $article['published_time'] }}" data-inertia="article:published_time">
                    @if ($article['modified_time'])
                        <meta property="article:modified_time" content="{{ $article['modified_time'] }}" data-inertia="article:modified_time">
                    @endif
                    @if ($article['author'])
                        <meta property="article:author" content="{{ $article['author'] }}" data-inertia="article:author">
                    @endif
                    @if ($article['section'])
                        <meta property="article:section" content="{{ $article['section'] }}" data-inertia="article:section">
                    @endif
                    @foreach ($article['tags'] as $index => $tag)
                        <meta property="article:tag" content="{{ $tag }}" data-inertia="article:tag:{{ $index }}">
                    @endforeach
                @endif
                @if ($props['json_ld'] ?? null)
                    <script type="application/ld+json" data-inertia="json-ld">@json($props['json_ld'])</script>
                @endif
            @endif
        </x-inertia::head>
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
