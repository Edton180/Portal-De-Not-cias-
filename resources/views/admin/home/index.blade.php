@extends('admin.layouts.app')
@section('title', 'Página inicial')
@section('subtitle', 'Monte a capa do portal: cada bloco é uma seção. Arraste (ou use ↑ ↓) para mudar a ordem, ligue/desligue e edite. As mudanças entram no ar na hora.')
@section('actions')<a class="btn btn-ghost" href="{{ route('home') }}" target="_blank" rel="noopener">Ver a página inicial ↗</a>@endsection
@section('content')
<div class="cols">
    <div class="card">
        <h2>Modelos prontos de organização</h2>
        <p class="help">Aplicar um modelo troca todas as seções de uma vez (bom para começar). Depois ajuste à vontade.</p>
        <form method="post" action="{{ route('admin.home.preset') }}" data-confirm="Aplicar o modelo vai substituir todas as seções atuais. Continuar?" style="margin-top:10px">
            @csrf
            <div class="preset-pick">
                @foreach ($presets as $k => $p)<label><input type="radio" name="preset" value="{{ $k }}" @checked($loop->first)><span><strong>{{ $p['label'] }}</strong><br><small class="muted">{{ $p['description'] }}</small></span></label>@endforeach
            </div>
            <button class="btn btn-dark" style="margin-top:10px" type="submit">Aplicar modelo</button>
        </form>
    </div>
    <div class="card">
        <h2>Adicionar seção</h2>
        <form method="post" action="{{ route('admin.home.store') }}" style="margin-top:12px">
            @csrf
            @include('admin.home._fields', ['s' => null])
            <button class="btn" type="submit">Adicionar no fim</button>
        </form>
    </div>
</div>

<ul class="sortable" data-sortable="{{ route('admin.home.reorder') }}">
    @foreach ($sections as $s)
        <li data-id="{{ $s->id }}">
            <div class="s-row {{ $s->is_active ? '' : 'off' }}">
                <span class="handle" title="Arraste">⠿</span>
                <span class="pill pill-{{ $s->type === 'ad' ? 'purple' : ($s->type === 'category' ? 'blue' : 'gray') }}">{{ $s->typeLabel() }}</span>
                <div class="s-title"><strong>{{ $s->displayTitle() }}</strong>
                    <small>{{ \App\Models\HomeSection::TYPES[$s->type]['hint'] ?? '' }}
                        @if ($s->option('style')) · formato: {{ \App\Models\HomeSection::STYLES[$s->option('style')] ?? config('themes.layouts.'.$s->option('style')) ?? $s->option('style') }}@endif
                        @if ($s->type === 'ad') · {{ config('ads.positions.'.$s->option('position').'.label') }}@endif
                        @unless ($s->is_active) · <b>desligada</b>@endunless</small></div>
                <button type="button" class="btn btn-xs btn-ghost" data-move="up">↑</button><button type="button" class="btn btn-xs btn-ghost" data-move="down">↓</button>
                <form method="post" action="{{ route('admin.home.toggle', $s) }}">@csrf<button class="btn btn-xs btn-ghost">{{ $s->is_active ? 'Desligar' : 'Ligar' }}</button></form>
                <button type="button" class="btn btn-xs" data-toggle="#sec-{{ $s->id }}">Editar</button>
                <form method="post" action="{{ route('admin.home.destroy', $s) }}" data-confirm="Remover esta seção?">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Remover</button></form>
            </div>
            <form id="sec-{{ $s->id }}" class="s-edit hidden" method="post" action="{{ route('admin.home.update', $s) }}">
                @csrf @method('PUT')
                @include('admin.home._fields', ['s' => $s])
                <button class="btn btn-sm" type="submit">Salvar seção</button>
            </form>
        </li>
    @endforeach
</ul>
@endsection
