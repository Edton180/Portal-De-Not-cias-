{{-- Ícones das redes sociais. Cada ícone pode ser trocado por uma imagem própria em Configurações › Redes sociais. --}}
@php($icons = (array) setting('social.icons', []))
@foreach (\App\Http\Controllers\Admin\SettingController::SOCIALS as $key => $label)
    @if (setting('social.'.$key))
        <a class="social-link social-{{ $key }}" href="{{ setting('social.'.$key) }}" target="_blank" rel="noopener me" aria-label="{{ $label }}" title="{{ $label }}">
            @if (! empty($icons[$key]))<img src="{{ media_url($icons[$key], 'original') }}" alt="" width="{{ $size ?? 18 }}" height="{{ $size ?? 18 }}">
            @elseif (in_array($key, ['facebook', 'instagram', 'x', 'youtube', 'tiktok', 'telegram', 'linkedin'], true))@include('site.partials.icon', ['n' => $key, 'size' => $size ?? 18])
            @elseif ($key === 'whatsapp_channel')@include('site.partials.icon', ['n' => 'whatsapp', 'size' => $size ?? 18])
            @else<span class="social-letter" style="width:{{ $size ?? 18 }}px;height:{{ $size ?? 18 }}px">{{ mb_substr($label, 0, 1) }}</span>@endif
        </a>
    @endif
@endforeach
@foreach ((array) setting('social.extra', []) as $x)
    <a class="social-link" href="{{ $x['url'] }}" target="_blank" rel="noopener me" aria-label="{{ $x['name'] }}" title="{{ $x['name'] }}">
        @if (! empty($x['icon']))<img src="{{ media_url($x['icon'], 'original') }}" alt="" width="{{ $size ?? 18 }}" height="{{ $size ?? 18 }}">@else<span class="social-letter" style="width:{{ $size ?? 18 }}px;height:{{ $size ?? 18 }}px">{{ mb_substr($x['name'], 0, 1) }}</span>@endif
    </a>
@endforeach
