{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc><changefreq>always</changefreq><priority>1.0</priority></url>
    <url><loc>{{ route('latest') }}</loc><changefreq>always</changefreq></url>
@foreach ($categories as $c)
    <url><loc>{{ $c->url() }}</loc><changefreq>hourly</changefreq><priority>0.8</priority></url>
@endforeach
@foreach ($pages as $p)
    <url><loc>{{ $p->url() }}</loc><lastmod>{{ $p->updated_at->toAtomString() }}</lastmod></url>
@endforeach
</urlset>
