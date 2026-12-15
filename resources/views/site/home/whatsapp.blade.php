@if (setting('site.whatsapp'))
<section class="home-sec sec-whatsapp"><div class="wrap">
    <a class="wa-banner" href="{{ whatsapp_url(setting('site.whatsapp'), setting('float.whatsapp_text')) }}" target="_blank" rel="noopener">
        @include('site.partials.icon', ['n' => 'whatsapp', 'size' => 44])
        <span><strong>{{ $section->title ?: 'Você que manda' }}</strong><small>{{ $section->option('text', 'Envie fotos, vídeos e relatos para a nossa equipe pelo WhatsApp.') }}</small></span>
        <em>{{ setting('site.whatsapp') }}</em>
    </a>
</div></section>
@endif
