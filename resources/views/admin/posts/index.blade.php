@extends('admin.layouts.app')
@section('title', 'Notícias')
@section('subtitle', auth()->user()->hasPermission('posts.edit_all') ? 'Todas as notícias do portal. Use os filtros e as ações em lote.' : 'Suas notícias. Envie para revisão quando terminar; um editor publica.')
@section('actions')
    @if (auth()->user()->hasPermission('posts.create'))
        <a class="btn btn-ghost" href="{{ route('admin.posts.create', ['tipo' => 'live']) }}">● Ao vivo</a>
        <a class="btn" href="{{ route('admin.posts.create') }}">+ Escrever notícia</a>
    @endif
@endsection
@section('content')
@php($tabs = ['' => 'Todas', 'published' => 'Publicadas', 'scheduled' => 'Agendadas', 'review' => 'Em revisão', 'draft' => 'Rascunhos', 'archived' => 'Arquivadas', 'trash' => 'Lixeira'])
<nav class="tabs">
    @foreach ($tabs as $k => $label)
        <a href="{{ route('admin.posts.index', array_filter(['status' => $k] + request()->except(['status', 'page']))) }}" class="{{ (string) request('status') === $k ? 'on' : '' }}">{{ $label }} <span class="n">{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
</nav>
<form class="filters" method="get">
    @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Título, chapéu ou número">
    <select name="categoria"><option value="">Todas as editorias</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('categoria') == $c->id)>{{ $c->parent_id ? '— ' : '' }}{{ $c->name }}</option>@endforeach</select>
    <select name="tipo"><option value="">Todos os tipos</option>@foreach (\App\Enums\PostType::options() as $k => $l)<option value="{{ $k }}" @selected(request('tipo') === $k)>{{ $l }}</option>@endforeach</select>
    @if (auth()->user()->hasPermission('posts.edit_all'))
        <select name="autor"><option value="">Todos os autores</option>@foreach ($authors as $a)<option value="{{ $a->id }}" @selected(request('autor') == $a->id)>{{ $a->name }}</option>@endforeach</select>
    @endif
    <button class="btn btn-ghost" type="submit">Filtrar</button>
    @if (request()->hasAny(['q', 'categoria', 'tipo', 'autor']))<a href="{{ route('admin.posts.index', ['status' => request('status')]) }}">limpar</a>@endif
</form>

<form class="bulkbar" method="post" action="{{ route('admin.posts.bulk') }}" data-bulk-form data-confirm="Aplicar a ação às notícias marcadas?">
    @csrf
    <select name="action" style="width:auto">
        @if (request('status') === 'trash')
            <option value="restore">Restaurar da lixeira</option>
            @if (auth()->user()->hasPermission('posts.delete'))<option value="force">Excluir para sempre</option>@endif
        @else
            @if (auth()->user()->hasPermission('posts.publish'))
                <option value="publish">Publicar</option>
                <option value="headline">Marcar como manchete</option>
                <option value="unheadline">Tirar das manchetes</option>
                <option value="unbreaking">Tirar do "Urgente"</option>
                <option value="archive">Arquivar (tirar do site)</option>
            @endif
            <option value="draft">Voltar para rascunho</option>
            <option value="delete">Enviar para a lixeira</option>
        @endif
    </select>
    <button class="btn btn-ghost btn-sm" type="submit">Aplicar às marcadas</button>
</form>

<div class="table-wrap">
<table class="t">
    <thead><tr><th><input type="checkbox" data-check-all aria-label="Marcar todas"></th><th></th><th>Notícia</th><th class="hide-sm">Editoria</th><th class="hide-sm">Autor</th><th>Situação</th><th class="hide-sm">Leituras</th><th></th></tr></thead>
    <tbody>
    @forelse ($posts as $p)
        <tr>
            <td><input type="checkbox" value="{{ $p->id }}" data-check-item aria-label="Marcar"></td>
            <td>@if ($p->cover_path)<img class="thumb" src="{{ $p->coverUrl('thumb') }}" alt="">@else<span class="thumb"></span>@endif</td>
            <td class="title">
                @if ($p->is_headline)<span class="flag flag-gold">Manchete</span>@endif
                @if ($p->isBreakingNow())<span class="flag flag-red">Urgente</span>@endif
                @if ($p->type->badge())<span class="flag">{{ $p->type->badge() }}</span>@endif
                @if ($p->is_sponsored)<span class="flag">Patrocinado</span>@endif
                @if ($p->trashed())<span>{{ $p->title }}</span>@else<a href="{{ route('admin.posts.edit', $p) }}">{{ $p->title }}</a>@endif
                <small>#{{ $p->id }} · {{ $p->published_at ? date_br($p->published_at, false) : 'atualizada '.date_br($p->updated_at) }}@if ($p->pending_comments) · <a href="{{ route('admin.comments.index') }}">{{ $p->pending_comments }} comentário(s) para moderar</a>@endif</small>
            </td>
            <td class="hide-sm">@if ($p->category)<span class="color-dot" style="background: {{ $p->category->color ?: '#999' }}"></span>{{ $p->category->name }}@endif</td>
            <td class="hide-sm">{{ $p->author?->name }}</td>
            <td>@include('admin.partials.status', ['post' => $p])</td>
            <td class="hide-sm">{{ number_br($p->views) }}</td>
            <td class="actions">
                @unless ($p->trashed())
                    <a class="btn btn-xs btn-ghost" href="{{ $p->url() }}" target="_blank" rel="noopener">{{ $p->isVisible() ? 'Ver' : 'Prévia' }}</a>
                    <button type="button" class="btn btn-xs btn-ghost" data-copy="{{ route('post.short', $p->id) }}">Copiar link</button>
                @endunless
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty">Nenhuma notícia encontrada.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $posts->links() }}
@endsection
