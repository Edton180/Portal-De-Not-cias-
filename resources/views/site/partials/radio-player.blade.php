{{-- Player da rádio online. Variantes: bar (barra fixa), block (player completo), mini (compacto), float (botão flutuante). Só existe se a rádio estiver ativa.
     Estilo (skin) e cor vêm de Configurações › Rádio, TV e extras. --}}
@php
    use App\Support\LiveMedia;
    $variant = $variant ?? 'block';
    $auto = \App\Support\AutoDj::isOn();
    $live = LiveMedia::radioLive();
    $liveYt = $live['embed'] ?? null;
    $stream = $auto ? 'autodj' : ($liveYt ? 'youtube' : LiveMedia::radioStream());
    $radioName = setting('radio.name') ?: 'Rádio ao vivo';
    $air = LiveMedia::radioOnAir();
    $now = $auto ? (\App\Support\AutoDj::now()['track']->label() ?? LiveMedia::radioNow()) : LiveMedia::radioNow();
    $next = $variant === 'block' ? LiveMedia::radioNext() : null;
    $skin = LiveMedia::radioSkin();
    $color = LiveMedia::radioColor();
    $logo = ($live['logo'] ?? null) ?: (setting('radio.logo') ? media_url(setting('radio.logo'), 'original') : null);
    $wa = preg_replace('/\D+/', '', (string) setting('site.whatsapp'));
    $canRequest = $variant === 'block' && setting('radio.request') && $wa !== '';
    $full = $variant === 'block';
@endphp
@if ($stream)
<div class="radio radio-{{ $variant }} skin-{{ $skin }}" data-radio data-mode="{{ $auto ? 'autodj' : 'stream' }}" data-stream="{{ ($auto || $liveYt) ? '' : $stream }}"@if ($liveYt) data-live-yt="{{ $liveYt }}"@endif data-now-url="{{ route('radio.now') }}" data-name="{{ $radioName }}" data-logo="{{ $logo }}" data-state="idle" @if ($color) style="--rc:{{ $color }}" @endif>
    @if ($variant === 'float')
        <button type="button" class="radio-fab" data-radio-fab aria-label="Abrir a rádio ao vivo" aria-expanded="false">@include('site.partials.icon', ['n' => 'radio', 'size' => 24])<span class="radio-fab-dot" aria-hidden="true"></span></button>
        <div class="radio-panel" data-radio-panel hidden>
    @endif
    @if ($full || $logo)
        <div class="radio-cover" aria-hidden="true">
            @if ($logo)<img src="{{ $logo }}" alt="" data-radio-art data-fallback="{{ $logo }}">@else<img src="" alt="" data-radio-art hidden>@include('site.partials.icon', ['n' => 'radio', 'size' => 40])@endif
        </div>
    @endif
    <div class="radio-main">
        <div class="radio-head">
            <span class="radio-live"><i></i>AO VIVO</span>
            <span class="radio-eq" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            @if ($full)<strong class="radio-name">{{ $radioName }}</strong>@endif
        </div>
        <div class="radio-text">
            @if (! $full)<strong>{{ $radioName }}</strong>@endif
            <span class="radio-song" data-radio-now>{{ $now ?: ($full && setting('radio.slogan') ? setting('radio.slogan') : 'Transmissão ao vivo') }}</span>
            @if ($full)
                <span class="radio-program" data-radio-program>@if ($air)No ar: <b>{{ $air['name'] }}</b>@if ($air['host']) com {{ $air['host'] }}@endif @endif</span>
                <span class="radio-next" data-radio-next>@if ($next)A seguir: {{ $next['name'] }} · {{ $next['when'] }}@endif</span>
            @endif
        </div>
        <span class="radio-status" data-radio-status aria-live="polite"></span>
    </div>
    <div class="radio-controls">
        <button type="button" class="radio-btn" data-radio-toggle aria-label="Ouvir {{ $radioName }}">
            <span class="radio-ico radio-ico-play">@include('site.partials.icon', ['n' => 'play-solid', 'size' => 24])</span>
            <span class="radio-ico radio-ico-pause">@include('site.partials.icon', ['n' => 'pause', 'size' => 22])</span>
        </button>
        @if ($variant !== 'mini')
            <label class="radio-vol"><span class="sr-only">Volume</span><input type="range" min="0" max="1" step="0.05" value="1" data-radio-vol></label>
        @endif
        @if ($full)
            <label class="radio-sleep" title="Desligar sozinha depois de um tempo"><span class="sr-only">Desligar sozinha</span>
                <select data-radio-sleep aria-label="Desligar sozinha">
                    <option value="0">Sem timer</option><option value="15">Desligar em 15 min</option><option value="30">Desligar em 30 min</option><option value="60">Desligar em 1 h</option>
                </select>
            </label>
            <button type="button" class="radio-act" data-radio-share data-title="{{ $radioName }}" data-url="{{ route('radio') }}">Compartilhar</button>
            @if ($canRequest)<a class="radio-act radio-request" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}?text={{ rawurlencode((string) (setting('radio.request_text') ?: 'Quero pedir uma música na rádio:')) }}">Peça sua música</a>@endif
        @endif
        @if ($variant !== 'mini')
            <a class="radio-pop" href="{{ route('radio.window') }}" data-radio-popup title="Abrir o player em uma janela e continuar navegando" aria-label="Abrir o player em uma janela">@include('site.partials.icon', ['n' => 'popout', 'size' => 16])</a>
        @endif
    </div>
    @if ($variant === 'float')
        </div>
    @endif
</div>
@endif
