@if (\App\Support\LiveMedia::safeUrl((string) setting('float.notifications_url')))
<section class="home-sec sec-notify"><div class="wrap">
    <a class="notify-card" href="{{ \App\Support\LiveMedia::safeUrl((string) setting('float.notifications_url')) }}" target="_blank" rel="noopener">
        @include('site.partials.icon', ['n' => 'bell', 'size' => 36])
        <span><strong>{{ $section->title ?: 'Ative as notificações' }}</strong><small>{{ $section->option('text', 'Receba todo o conteúdo em primeira mão.') }}</small></span>
        <em>Quero receber</em>
    </a>
</div></section>
@endif
