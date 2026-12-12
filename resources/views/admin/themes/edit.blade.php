@extends('admin.layouts.app')
@section('title', 'Personalizar tema '.$theme['name'])
@section('subtitle', 'As mudanças valem para este tema. "Restaurar original" desfaz tudo.')
@section('actions')
    <a class="btn btn-ghost" href="{{ route('admin.themes.index') }}">← Temas</a>
    <form method="post" action="{{ route('admin.themes.reset', $key) }}" data-confirm="Voltar este tema às cores e opções originais?">@csrf<button class="btn btn-ghost">Restaurar original</button></form>
@endsection
@section('content')
<form method="post" action="{{ route('admin.themes.update', $key) }}">
    @csrf @method('PUT')
    <div class="split">
        <div>
            <div class="card">
                <h2>Cores</h2>
                <div class="row" style="margin-top:12px">
                    @foreach (config('themes.color_labels') as $name => $label)
                        <div class="field"><label>{{ $label }}</label><div class="color-row" data-color><input type="color" value="{{ $theme['colors'][$name] }}"><input type="text" name="colors[{{ $name }}]" value="{{ old('colors.'.$name, $theme['colors'][$name]) }}" pattern="#[0-9a-fA-F]{6}"><span class="muted small">original {{ $original['colors'][$name] }}</span></div></div>
                    @endforeach
                </div>
            </div>
            <div class="card">
                <h2>CSS próprio (avançado)</h2>
                <p class="help">Vale para o site inteiro, com qualquer tema. Ex.: <code>.card-title{letter-spacing:0}</code></p>
                <textarea class="code" name="custom_css" rows="8" style="margin-top:8px">{{ old('custom_css', $customCss) }}</textarea>
            </div>
        </div>
        <div class="card sticky-actions">
            <h2>Estrutura</h2>
            <div class="field" style="margin-top:12px"><label>Formato da página inicial (manchetes)</label><select name="layout">@foreach (config('themes.layouts') as $k => $l)<option value="{{ $k }}" @selected($theme['layout'] === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="field"><label>Cabeçalho</label><select name="header">@foreach (config('themes.headers') as $k => $l)<option value="{{ $k }}" @selected($theme['header'] === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="field"><label>Fonte dos títulos</label><select name="font_heading">@foreach (config('themes.fonts') as $k => $f)<option value="{{ $k }}" @selected($theme['font_heading'] === $k)>{{ $f['label'] }}</option>@endforeach</select></div>
            <div class="field"><label>Fonte do texto</label><select name="font_body">@foreach (config('themes.fonts') as $k => $f)<option value="{{ $k }}" @selected($theme['font_body'] === $k)>{{ $f['label'] }}</option>@endforeach</select></div>
            <div class="field"><label>Arredondamento dos cantos (px)</label><input type="number" name="radius" min="0" max="24" value="{{ (int) $theme['radius'] }}"></div>
            <button class="btn" type="submit" style="width:100%;justify-content:center">Salvar personalização</button>
            <p class="help">Para trocar o logo e o ícone, vá em Configurações › Logo e ícone.</p>
        </div>
    </div>
</form>
@endsection
