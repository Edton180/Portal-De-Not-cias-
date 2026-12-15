@if (\App\Support\LiveMedia::weatherOn())
<section class="home-sec sec-weather"><div class="wrap">
    <a class="weather-card" href="{{ \App\Support\LiveMedia::safeUrl((string) setting('weather.url')) }}" target="_blank" rel="noopener">
        @include('site.partials.icon', ['n' => 'cloud', 'size' => 40])
        <span><strong>{{ $section->title ?: 'Clima' }}@if (setting('weather.city')) · {{ setting('weather.city') }}@endif</strong><small>Ver a previsão do tempo para os próximos dias ›</small></span>
    </a>
</div></section>
@endif
