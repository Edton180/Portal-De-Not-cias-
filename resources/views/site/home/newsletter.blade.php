@if (setting('newsletter.enabled', true))
<section class="home-sec sec-newsletter"><div class="wrap"><div class="nl-band">@include('site.partials.newsletter-form')</div></div></section>
@endif
