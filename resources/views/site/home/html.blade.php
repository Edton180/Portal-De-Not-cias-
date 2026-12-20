<section class="home-sec sec-html">
    <div class="wrap">
        @include('site.home._head')
        <div class="richtext">{!! \App\Support\HtmlSanitizer::clean((string) $section->option('html')) !!}</div>
    </div>
</section>
