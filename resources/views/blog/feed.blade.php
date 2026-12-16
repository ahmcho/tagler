{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $title }}</title>
        <link>{{ $link }}</link>
        <description>{{ $title }}</description>
        <language>{{ $language }}</language>
        <atom:link href="{{ $feed_url }}" rel="self" type="application/rss+xml" />
        @foreach ($items as $item)
            <item>
                <title>{{ $item['title'] }}</title>
                <link>{{ $item['link'] }}</link>
                <guid isPermaLink="true">{{ $item['link'] }}</guid>
                <pubDate>{{ $item['published_at'] }}</pubDate>
                @if (filled($item['description']))
                    <description>{{ $item['description'] }}</description>
                @endif
            </item>
        @endforeach
    </channel>
</rss>
