@extends('admin.layouts.app')
@section('title', 'Imagens e vídeos')
@section('subtitle', 'Fotos de qualquer formato e tamanho (JPG, PNG, WebP, GIF, BMP, AVIF, HEIC do iPhone, TIFF) — nunca são cortadas, só reduzidas quando muito grandes — e vídeos MP4, WebM ou MOV para usar dentro das matérias.')
@section('content')
<div class="card">
    <form class="inline-form" method="post" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="field"><label>Enviar fotos ou vídeos (até 20 de uma vez)</label><input type="file" name="files[]" accept="image/*,video/*,.heic,.heif" multiple required><small>Vídeo até {{ config('portal.video_max_mb') }} MB (limite do servidor: {{ ini_get('upload_max_filesize') }}).</small></div>
        <div class="field"><label>Descrição (texto alternativo)</label><input type="text" name="alt" maxlength="255"></div>
        <div class="field"><label>Crédito</label><input type="text" name="credit" maxlength="150"></div>
        <button class="btn" type="submit">Enviar</button>
    </form>
</div>
<form class="filters" method="get"><input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar pelo nome ou descrição"><button class="btn btn-ghost">Buscar</button></form>
<div class="media-grid">
    @forelse ($items as $m)
        <div class="media-item">
            @if ($m->isVideo())
                <a href="{{ $m->url() }}" target="_blank" rel="noopener" class="mi-video">@if ($m->posterUrl('thumb'))<img src="{{ $m->posterUrl('thumb') }}" alt="" loading="lazy">@endif<span>▶ vídeo</span></a>
            @else
                <a href="{{ $m->url('original') }}" target="_blank" rel="noopener"><img src="{{ $m->url('thumb') }}" alt="{{ $m->alt }}" loading="lazy"></a>
            @endif
            <div class="mi-body">
                <span class="muted" title="{{ $m->original_name }}">@if ($m->width){{ $m->width }}×{{ $m->height }} · @endif{{ $m->size > 1048576 ? number_br($m->size / 1048576, 1).' MB' : number_br($m->size / 1024).' KB' }}</span>
                <form method="post" action="{{ route('admin.media.update', $m) }}">@csrf @method('PUT')
                    <input type="text" name="alt" value="{{ $m->alt }}" placeholder="Descrição">
                    <input type="text" name="credit" value="{{ $m->credit }}" placeholder="Crédito" style="margin-top:4px">
                    <button class="btn btn-xs btn-ghost" style="margin-top:4px">Salvar</button>
                </form>
                <div style="display:flex;gap:4px">
                    <button type="button" class="btn btn-xs btn-ghost" data-copy="{{ $m->url('large') }}">Copiar link</button>
                    <form method="post" action="{{ route('admin.media.destroy', $m) }}" data-confirm="Excluir este arquivo? Notícias que usam o arquivo ficarão sem ele.">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Excluir</button></form>
                </div>
            </div>
        </div>
    @empty
        <p class="empty">Nada enviado ainda.</p>
    @endforelse
</div>
{{ $items->links() }}
@endsection
