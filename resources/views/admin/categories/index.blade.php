@extends('admin.layouts.app')
@section('title', 'Editorias')
@section('subtitle', 'Arraste para mudar a ordem (é a ordem das abas do menu quando o menu não foi montado à mão). Subeditorias aparecem como submenu, por exemplo Região › cidades.')
@section('actions')<a class="btn" href="{{ route('admin.categories.create') }}">+ Nova editoria</a>@endsection
@section('content')
<ul class="sortable" data-sortable="{{ route('admin.categories.reorder') }}">
    @foreach ($categories as $c)
        <li data-id="{{ $c->id }}">
            <div class="s-row {{ $c->is_active ? '' : 'off' }}">
                <span class="handle" title="Arraste">⠿</span>
                <span class="color-dot" style="background: {{ $c->color ?: '#999' }}"></span>
                <div class="s-title"><strong>{{ $c->name }}</strong><small>/{{ $c->slug }} · {{ $c->posts_count }} notícia(s) · {{ $c->show_in_menu ? 'no menu' : 'fora do menu' }} · {{ $c->show_on_home ? 'na página inicial' : 'fora da página inicial' }}@unless ($c->is_active) · desativada @endunless</small></div>
                <button type="button" class="btn btn-xs btn-ghost" data-move="up" title="Subir">↑</button><button type="button" class="btn btn-xs btn-ghost" data-move="down" title="Descer">↓</button>
                <a class="btn btn-xs btn-ghost" href="{{ $c->url() }}" target="_blank" rel="noopener">Ver</a>
                <a class="btn btn-xs" href="{{ route('admin.categories.edit', $c) }}">Editar</a>
            </div>
            @if ($c->children->isNotEmpty())
                <ul class="sub-list">
                    @foreach ($c->children as $ch)
                        <li><div class="s-row"><span class="muted">↳</span><div class="s-title"><strong>{{ $ch->name }}</strong><small>/{{ $ch->slug }} · {{ $ch->posts_count }} notícia(s)</small></div><a class="btn btn-xs" href="{{ route('admin.categories.edit', $ch) }}">Editar</a></div></li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ul>
@endsection
