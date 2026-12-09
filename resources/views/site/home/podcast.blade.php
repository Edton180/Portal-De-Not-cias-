@if (\App\Support\LiveMedia::podcastOn())
<section class="home-sec sec-podcast"><div class="wrap podcast-band">
    @include('site.partials.icon', ['n' => 'mic', 'size' => 40])
    <div><h2>{{ $section->title ?: (setting('podcast.title') ?: 'Podcast') }}</h2><p>{{ $section->option('text', 'Ouça no seu aplicativo preferido.') }}</p></div>
    <div class="podcast-links">@foreach (\App\Support\LiveMedia::podcastLinks() as $label => $url)<a class="btn" href="{{ $url }}" target="_blank" rel="noopener">{{ $label }}</a>@endforeach</div>
</div></section>
@endif
