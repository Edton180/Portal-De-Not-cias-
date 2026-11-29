{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <sitemap><loc>{{ route('sitemap.news') }}</loc></sitemap>
    <sitemap><loc>{{ route('sitemap.pages') }}</loc></sitemap>
@for ($i = 1; $i <= $pages; $i++)
    <sitemap><loc>{{ route('sitemap.posts', $i) }}</loc></sitemap>
@endfor
</sitemapindex>
