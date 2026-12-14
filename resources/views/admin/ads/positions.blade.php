@extends('admin.layouts.app')
@section('title', 'Posições e carrossel')
@section('subtitle', 'Cada posição pode mostrar um anúncio por vez (rodízio pelo peso), todos em carrossel passando sozinho — sem limite de banners — ou todos empilhados.')
@section('actions')<a class="btn" href="{{ route('admin.ads.create') }}">+ Novo anúncio</a>@endsection
@section('content')
<form method="post" action="{{ route('admin.ads.positions.save') }}">
    @csrf @method('PUT')
    <div class="table-wrap"><table class="t">
        <thead><tr><th>Posição</th><th class="hide-sm">Tamanhos sugeridos</th><th>No ar</th><th>Modo</th><th>Troca a cada</th><th></th></tr></thead>
        @foreach (config('ads.positions') as $k => $p)
            @continue($k === 'auto_google')
            <tr>
                <td class="title"><strong>{{ $p['label'] }}</strong><small>{{ $k }}</small></td>
                <td class="hide-sm small">{{ $p['sizes'] }}</td>
                <td>{{ $counts[$k] ?? 0 }}</td>
                <td><select name="positions[{{ $k }}][mode]">@foreach (config('ads.modes') as $m => $l)<option value="{{ $m }}" @selected(($config[$k]['mode'] ?? 'rotate') === $m)>{{ \Illuminate\Support\Str::before($l, ':') }}</option>@endforeach</select></td>
                <td><div style="display:flex;align-items:center;gap:4px"><input type="number" name="positions[{{ $k }}][interval]" min="2" max="60" value="{{ $config[$k]['interval'] ?? 6 }}" style="width:70px"> s</div></td>
                <td class="actions"><a class="btn btn-xs btn-ghost" href="{{ route('admin.ads.index', ['posicao' => $k]) }}">Anúncios</a> <a class="btn btn-xs" href="{{ route('admin.ads.create', ['posicao' => $k]) }}">+</a></td>
            </tr>
        @endforeach
    </table></div>
    <p style="margin-top:14px"><button class="btn" type="submit">Salvar modos</button></p>
</form>
<div class="card">
    <h2>Dicas</h2>
    <ul class="help">
        <li><b>Anúncio fixo</b>: as posições "Coluna lateral: fixo ao rolar", "Laterais fixas" e "Celular: faixa fixa" ficam paradas enquanto o leitor rola a página.</li>
        <li><b>Carrossel</b>: ideal para "Página inicial: carrossel de banners". Cadastre quantos banners quiser na posição; eles passam sozinhos, com bolinhas para navegar e pausa ao passar o mouse.</li>
        <li><b>AdSense e Ad Manager</b>: funcionam em qualquer posição. Em carrossel, prefira banners próprios (redes externas não devem ficar escondidas).</li>
    </ul>
</div>
@endsection
