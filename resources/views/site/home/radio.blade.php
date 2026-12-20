@if (\App\Support\LiveMedia::radioOn())
<section class="home-sec sec-radio"><div class="wrap">
    @include('site.home._head', ['link' => route('radio')])
    @include('site.partials.radio-player', ['variant' => 'block'])
</div></section>
@endif
