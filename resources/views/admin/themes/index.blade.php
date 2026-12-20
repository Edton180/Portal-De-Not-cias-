@extends('admin.layouts.app')
@section('title', 'Temas e cores')
@section('subtitle', 'Temas prontos inspirados nos grandes portais. Ative um com um clique e personalize cores, fontes, cabeçalho e o formato da página inicial.')
@section('actions')<a class="btn btn-ghost" href="{{ route('home') }}" target="_blank" rel="noopener">Ver o site ↗</a>@endsection
@section('content')
<div class="theme-grid">
    @foreach ($themes as $key => $t)
        @php($c = $t['colors'])
        <div class="theme-card {{ $active === $key ? 'on' : '' }}">
            <div class="theme-prev" style="background: {{ $c['bg'] }};--tr: {{ $t['radius'] }}">
                <div class="tp-head" style="background: {{ $c['header_bg'] }};color: {{ $c['header_text'] }};text-align: {{ $t['header'] === 'central' ? 'center' : 'left' }};font-family: {{ config('themes.fonts.'.$t['font_heading'].'.stack') }}">{{ setting('site.name') }}</div>
                <div class="tp-nav" style="background: {{ $c['nav_bg'] }}"></div>
                <div style="height:8px;background: {{ $c['breaking_bg'] }}"></div>
                <div class="tp-body"><div class="tp-lead" style="background: {{ $c['primary'] }}"></div><div class="tp-side"><i style="background: {{ $c['primary'] }}"></i><i style="background: {{ $c['text'] }}"></i><i style="background: {{ $c['muted'] }}"></i><i style="background: {{ $c['text'] }}"></i><i style="background: {{ $c['accent'] }}"></i></div></div>
            </div>
            <div class="theme-info">
                <div style="display:flex;justify-content:space-between;align-items:center"><strong>{{ $t['name'] }}</strong>@if ($active === $key)<span class="pill pill-green">Ativo</span>@elseif ($t['customized'])<span class="pill pill-blue">Personalizado</span>@endif</div>
                <p>{{ $t['description'] }}</p>
                <p class="small">Página inicial: {{ \Illuminate\Support\Str::before(config('themes.layouts.'.$t['layout']), ':') }} · Cabeçalho: {{ mb_strtolower(config('themes.headers.'.$t['header'])) }}</p>
                <div class="swatches">@foreach (['primary', 'accent', 'header_bg', 'nav_bg', 'bg', 'footer_bg'] as $k)<span style="background: {{ $c[$k] }}"></span>@endforeach</div>
                <div class="btns">
                    @if ($active !== $key)<form method="post" action="{{ route('admin.themes.activate', $key) }}">@csrf<button class="btn btn-sm">Ativar</button></form>@endif
                    <a class="btn btn-sm btn-ghost" href="{{ route('admin.themes.edit', $key) }}">Personalizar</a>
                </div>
            </div>
        </div>
    @endforeach
</div>
<div class="card" style="margin-top:18px">
    <h2>Tema próprio (para programadores)</h2>
    <p class="help">Crie a pasta <code>resources/themes/&lt;chave-do-tema&gt;/views</code> e copie para ela qualquer tela de <code>resources/views/site</code> que quiser mudar. Com o tema ativo, a cópia é usada no lugar da original. Passo a passo em docs/temas.md.</p>
</div>
@endsection
