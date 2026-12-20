@php($html = app(\App\Services\AdService::class)->render((string) $section->option('position', 'home_after_headline'), ['home' => true]))
@if ($html !== '')<section class="home-sec sec-ad"><div class="wrap">{!! $html !!}</div></section>@endif
