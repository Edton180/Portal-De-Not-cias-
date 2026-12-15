{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:media="http://search.yahoo.com/mrss/" xmlns:dc="http://purl.org/dc/elements/1.1/">
<channel>
    <title>{{ $channel['title'] }}</title>
    <link>{{ $channel['link'] }}</link>
    <description>{{ $channel['description'] }}</description>
    <language>pt-br</language>
    <lastBuildDate>{{ $channel['built'] }}</lastBuildDate>
    <ttl>{{ $channel['ttl'] }}</ttl>
    <atom:link href="{{ $channel['self'] }}" rel="self" type="application/rss+xml"/>
@foreach ($items as $i)
    <item>
        <title>{{ $i['title'] }}</title>
        <link>{{ $i['link'] }}</link>
        <guid isPermaLink="false">{{ $i['guid'] ?? $i['link'] }}</guid>
        <pubDate>{{ $i['date'] }}</pubDate>
        @if ($i['category'] !== '')<category>{{ $i['category'] }}</category>@endif
        <dc:creator>{{ $i['creator'] }}</dc:creator>
        <description>{{ $i['description'] }}</description>
        @if ($i['image'])<media:content url="{{ $i['image'] }}" medium="image"/>@endif
    </item>
@endforeach
</channel>
</rss>
