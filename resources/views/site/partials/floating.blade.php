{{-- Botões flutuantes: WhatsApp, rádio e TV. Cada um só aparece se estiver configurado. --}}
@php
    $side = setting('float.side', 'right') === 'left' ? 'left' : 'right';
    $wa = (bool) setting('float.whatsapp') && setting('site.whatsapp');
    $radioFloat = \App\Support\LiveMedia::radioAt('float');
    $tvFloat = \App\Support\LiveMedia::tvAt('float');
@endphp
@if ($wa || $radioFloat || $tvFloat)
<div class="floaters floaters-{{ $side }}" data-floaters>
    @if ($tvFloat)<a class="float-btn float-tv" href="{{ route('tv') }}" aria-label="{{ setting('tv.name') ?: 'TV ao vivo' }}" title="{{ setting('tv.name') ?: 'TV ao vivo' }}">@include('site.partials.icon', ['n' => 'tv', 'size' => 24])</a>@endif
    @if ($radioFloat)@include('site.partials.radio-player', ['variant' => 'float'])@endif
    @if ($wa)<a class="float-btn float-wa" href="{{ whatsapp_url(setting('site.whatsapp'), setting('float.whatsapp_text')) }}" target="_blank" rel="noopener" aria-label="Falar com a redação pelo WhatsApp" title="Fale com a gente no WhatsApp">@include('site.partials.icon', ['n' => 'whatsapp', 'size' => 28])</a>@endif
</div>
@endif
