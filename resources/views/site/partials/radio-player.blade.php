{{-- Player da rádio online. Variantes: bar (barra fixa), block (bloco), mini (compacto), float (botão flutuante). Só existe se a rádio estiver ativa. --}}
@php
    $variant = $variant ?? 'block';
    $stream = \App\Support\LiveMedia::radioStream();
    $radioName = setting('radio.name') ?: 'Rádio ao vivo';
    $now = \App\Support\LiveMedia::radioNow();
@endphp
@if ($stream)
<div class="radio radio-{{ $variant }}" data-radio data-stream="{{ $stream }}" data-state="idle">
    @if ($variant === 'float')
        <button type="button" class="radio-fab" data-radio-fab aria-label="Abrir a rádio ao vivo" aria-expanded="false">@include('site.partials.icon', ['n' => 'radio', 'size' => 24])<span class="radio-fab-dot" aria-hidden="true"></span></button>
        <div class="radio-panel" data-radio-panel hidden>
    @endif
    <span class="radio-live"><i></i>AO VIVO</span>
    <button type="button" class="radio-btn" data-radio-toggle aria-label="Ouvir {{ $radioName }}">
        <span class="radio-ico radio-ico-play">@include('site.partials.icon', ['n' => 'play', 'size' => 20])</span>
        <span class="radio-ico radio-ico-pause">@include('site.partials.icon', ['n' => 'pause', 'size' => 20])</span>
    </button>
    <span class="radio-info">
        @if (setting('radio.logo') && $variant !== 'bar')<img class="radio-logo" src="{{ media_url(setting('radio.logo'), 'original') }}" alt="">@endif
        <span class="radio-text"><strong>{{ $radioName }}</strong><small data-radio-now>{{ $now ?: 'Transmissão ao vivo' }}</small></span>
    </span>
    <span class="radio-status" data-radio-status aria-live="polite"></span>
    @if ($variant !== 'mini')
        <label class="radio-vol"><span class="sr-only">Volume</span><input type="range" min="0" max="1" step="0.05" value="1" data-radio-vol></label>
        <a class="radio-pop" href="{{ route('radio.window') }}" data-radio-popup title="Abrir o player em uma janela e continuar navegando" aria-label="Abrir o player em uma janela">@include('site.partials.icon', ['n' => 'popout', 'size' => 16])</a>
    @endif
    @if ($variant === 'float')
        </div>
    @endif
</div>
@endif
