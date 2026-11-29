{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
@foreach ($posts as $p)
    <url>
        <loc>{{ $p->url() }}</loc>
        <news:news>
            <news:publication><news:name>{{ setting('seo.news_publication') ?: setting('site.name') }}</news:name><news:language>pt</news:language></news:publication>
            <news:publication_date>{{ $p->published_at->toIso8601String() }}</news:publication_date>
            <news:title>{{ $p->title }}</news:title>
        </news:news>
    </url>
@endforeach
</urlset>
