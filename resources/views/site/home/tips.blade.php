@if (setting('tips.enabled', true))
<section class="home-sec sec-tips">
    <div class="wrap tips-band">
        <div>
            <h2>{{ $section->title ?: 'Viu algo que é notícia?' }}</h2>
            <p>{{ $section->option('text', 'Mande fotos, vídeos e informações para a nossa redação. Você pode pedir para não ter o nome divulgado.') }}</p>
        </div>
        <div class="tips-actions">
            <a class="btn" href="{{ route('tips.create') }}">Envie sua notícia</a>
            @if (setting('site.whatsapp'))<a class="btn btn-whatsapp" href="{{ whatsapp_url(setting('site.whatsapp')) }}" target="_blank" rel="noopener">@include('site.partials.icon', ['n' => 'whatsapp']) WhatsApp da redação</a>@endif
        </div>
    </div>
</section>
@endif
