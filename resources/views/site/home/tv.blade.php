@if (\App\Support\LiveMedia::tvOn())
<section class="home-sec sec-tv"><div class="wrap">
    @include('site.home._head', ['link' => route('tv')])
    @include('site.partials.tv-embed')
</div></section>
@endif
