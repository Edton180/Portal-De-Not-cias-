@extends('admin.layouts.app')
@section('title', 'Menus e abas')
@section('subtitle', 'Monte as abas do site como nos grandes portais: editorias, submenus (ex.: Região › cidades), páginas e links. Arraste para ordenar.')
@section('content')
<nav class="tabs">
    @foreach (\App\Models\MenuItem::LOCATIONS as $k => $l)<a href="{{ route('admin.menus.index', ['local' => $k]) }}" class="{{ $location === $k ? 'on' : '' }}">{{ $l }}</a>@endforeach
</nav>
@if ($location === 'header' && $items->isEmpty())
    <div class="alert info">Este menu está vazio, então o site mostra automaticamente as editorias marcadas "aparece no menu", na ordem de Editorias. Adicione um item para montar o menu à mão.</div>
@endif
<div class="card">
    <h2>Adicionar item</h2>
    <form method="post" action="{{ route('admin.menus.store') }}" style="margin-top:12px">
        @csrf <input type="hidden" name="location" value="{{ $location }}">
        @include('admin.menus._link', ['item' => null])
        <button class="btn" type="submit">Adicionar</button>
    </form>
</div>
<ul class="sortable" data-sortable="{{ route('admin.menus.reorder') }}">
    @foreach ($items as $item)
        <li data-id="{{ $item->id }}">
            <div class="s-row">
                <span class="handle">⠿</span>
                <div class="s-title"><strong>{{ $item->label }}</strong><small>{{ $item->href() }}{{ $item->new_tab ? ' · nova aba' : '' }}</small></div>
                <button type="button" class="btn btn-xs btn-ghost" data-move="up">↑</button><button type="button" class="btn btn-xs btn-ghost" data-move="down">↓</button>
                <button type="button" class="btn btn-xs" data-toggle="#edit-{{ $item->id }}">Editar</button>
                <form method="post" action="{{ route('admin.menus.destroy', $item) }}" data-confirm="Remover {{ $item->label }} do menu?">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Remover</button></form>
            </div>
            <form id="edit-{{ $item->id }}" class="s-edit hidden" method="post" action="{{ route('admin.menus.update', $item) }}">@csrf @method('PUT')<input type="hidden" name="location" value="{{ $location }}">@include('admin.menus._link', ['item' => $item])<button class="btn btn-sm">Salvar</button></form>
            @if ($item->children->isNotEmpty())
                <ul class="sub-list sortable" data-sortable="{{ route('admin.menus.reorder') }}">
                    @foreach ($item->children as $ch)
                        <li data-id="{{ $ch->id }}">
                            <div class="s-row"><span class="handle">⠿</span><div class="s-title"><strong>{{ $ch->label }}</strong><small>{{ $ch->href() }}</small></div>
                                <button type="button" class="btn btn-xs" data-toggle="#edit-{{ $ch->id }}">Editar</button>
                                <form method="post" action="{{ route('admin.menus.destroy', $ch) }}" data-confirm="Remover {{ $ch->label }}?">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Remover</button></form></div>
                            <form id="edit-{{ $ch->id }}" class="s-edit hidden" method="post" action="{{ route('admin.menus.update', $ch) }}">@csrf @method('PUT')<input type="hidden" name="location" value="{{ $location }}">@include('admin.menus._link', ['item' => $ch])<button class="btn btn-sm">Salvar</button></form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ul>
@endsection
