{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach ($posts as $p)
    <url>
        <loc>{{ $p->url() }}</loc>
        <lastmod>{{ ($p->updated_at ?? $p->published_at)->toAtomString() }}</lastmod>
        @if ($p->cover_path)<image:image><image:loc>{{ $p->coverUrl('large') }}</image:loc></image:image>@endif
    </url>
@endforeach
</urlset>
