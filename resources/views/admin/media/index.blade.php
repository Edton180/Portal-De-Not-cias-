@extends('admin.layouts.app')
@section('title', 'Imagens')
@section('subtitle', 'Todas as imagens enviadas. Cada imagem ganha versões leves (WebP) para celular e listas.')
@section('content')
<div class="card">
    <form class="inline-form" method="post" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="field"><label>Enviar imagens (até 20 de uma vez)</label><input type="file" name="files[]" accept="image/*" multiple required></div>
        <div class="field"><label>Descrição (texto alternativo)</label><input type="text" name="alt" maxlength="255"></div>
        <div class="field"><label>Crédito</label><input type="text" name="credit" maxlength="150"></div>
        <button class="btn" type="submit">Enviar</button>
    </form>
</div>
<form class="filters" method="get"><input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar pelo nome ou descrição"><button class="btn btn-ghost">Buscar</button></form>
<div class="media-grid">
    @forelse ($items as $m)
        <div class="media-item">
            <a href="{{ $m->url('original') }}" target="_blank" rel="noopener"><img src="{{ $m->url('thumb') }}" alt="{{ $m->alt }}" loading="lazy"></a>
            <div class="mi-body">
                <span class="muted" title="{{ $m->original_name }}">{{ $m->width }}×{{ $m->height }} · {{ number_br($m->size / 1024) }} KB</span>
                <form method="post" action="{{ route('admin.media.update', $m) }}">@csrf @method('PUT')
                    <input type="text" name="alt" value="{{ $m->alt }}" placeholder="Descrição">
                    <input type="text" name="credit" value="{{ $m->credit }}" placeholder="Crédito" style="margin-top:4px">
                    <button class="btn btn-xs btn-ghost" style="margin-top:4px">Salvar</button>
                </form>
                <div style="display:flex;gap:4px">
                    <button type="button" class="btn btn-xs btn-ghost" data-copy="{{ $m->url('large') }}">Copiar link</button>
                    <form method="post" action="{{ route('admin.media.destroy', $m) }}" data-confirm="Excluir esta imagem? Notícias que usam a imagem ficarão sem ela.">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Excluir</button></form>
                </div>
            </div>
        </div>
    @empty
        <p class="empty">Nenhuma imagem enviada ainda.</p>
    @endforelse
</div>
{{ $items->links() }}
@endsection
