@extends('admin.layouts.app')
@section('title', $page->exists ? 'Editar página' : 'Nova página')
@section('content')
<form method="post" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}">
    @csrf @if ($page->exists) @method('PUT') @endif
    <div class="split">
        <div class="card">
            <div class="field"><label>Título</label><input id="ptitle" class="input-title" type="text" name="title" value="{{ old('title', $page->title) }}" required></div>
            <div class="field"><label>Conteúdo</label><textarea name="body" data-editor>{{ old('body', $page->body) }}</textarea></div>
        </div>
        <div class="card sticky-actions">
            <div class="field"><label>Endereço</label><input type="text" name="slug" value="{{ old('slug', $page->slug) }}" data-slug-from="#ptitle"></div>
            <div class="field"><label>Ordem no rodapé</label><input type="number" name="position" value="{{ old('position', $page->position) }}"></div>
            <div class="field"><label>Descrição para o Google</label><textarea name="seo_description" rows="2" maxlength="300">{{ old('seo_description', $page->seo_description) }}</textarea></div>
            <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))> Publicada</label>
            <label class="check"><input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->show_in_footer))> Mostrar no rodapé</label>
            <button class="btn" type="submit">Salvar</button>
            @if ($page->exists)<p><button class="link link-danger" type="submit" form="del-page" data-confirm-click="Excluir esta página?">Excluir página</button></p>@endif
        </div>
    </div>
</form>
@if ($page->exists)<form id="del-page" method="post" action="{{ route('admin.pages.destroy', $page) }}">@csrf @method('DELETE')</form>@endif
@include('admin.partials.media-modal')
@endsection
