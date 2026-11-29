{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:media="http://search.yahoo.com/mrss/" xmlns:dc="http://purl.org/dc/elements/1.1/">
<channel>
    <title>{{ setting('site.name') }}{{ $category ? ' - '.$category->name : '' }}</title>
    <link>{{ $category ? $category->url() : route('home') }}</link>
    <description>{{ $category?->description ?: setting('seo.description') }}</description>
    <language>pt-br</language>
    <atom:link href="{{ url()->current() }}" rel="self" type="application/rss+xml"/>
@foreach ($posts as $p)
    <item>
        <title>{{ $p->title }}</title>
        <link>{{ $p->url() }}</link>
        <guid isPermaLink="false">{{ route('post.short', $p->id) }}</guid>
        <pubDate>{{ $p->published_at->toRssString() }}</pubDate>
        @if ($p->category)<category>{{ $p->category->name }}</category>@endif
        @if ($p->author)<dc:creator>{{ $p->author->name }}</dc:creator>@endif
        <description>{{ $p->summary(300) }}</description>
        @if ($p->cover_path)<media:content url="{{ $p->coverUrl('large') }}" medium="image"/>@endif
    </item>
@endforeach
</channel>
</rss>
