@extends('admin.layouts.app')
@section('title', $category->exists ? 'Editar editoria' : 'Nova editoria')
@section('content')
<div class="split">
<form class="card" method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
    @csrf @if ($category->exists) @method('PUT') @endif
    <div class="row">
        <div class="field"><label>Nome</label><input id="cname" type="text" name="name" value="{{ old('name', $category->name) }}" required maxlength="80"></div>
        <div class="field"><label>Endereço</label><input type="text" name="slug" value="{{ old('slug', $category->slug) }}" data-slug-from="#cname"><small>Fica em {{ url('/') }}/<b>endereco</b></small></div>
    </div>
    <div class="row">
        <div class="field"><label>Editoria mãe (para subeditoria)</label><select name="parent_id"><option value="">Nenhuma (editoria principal)</option>@foreach ($parents as $p)<option value="{{ $p->id }}" @selected(old('parent_id', $category->parent_id) == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="field"><label>Cor</label><div class="color-row" data-color><input type="color" value="{{ old('color', $category->color ?: '#c4170c') }}"><input type="text" name="color" value="{{ old('color', $category->color) }}" placeholder="#c4170c"></div><small>Usada no chapéu e no título do bloco.</small></div>
    </div>
    <div class="field"><label>Descrição</label><textarea name="description" rows="2" maxlength="500">{{ old('description', $category->description) }}</textarea></div>
    <div class="field"><label>Formato padrão do bloco na página inicial</label><select name="home_style">@foreach (\App\Models\Category::HOME_STYLES as $k => $l)<option value="{{ $k }}" @selected(old('home_style', $category->home_style) === $k)>{{ $l }}</option>@endforeach</select></div>
    <label class="check"><input type="checkbox" name="show_in_menu" value="1" @checked(old('show_in_menu', $category->show_in_menu))> Aparece no menu de editorias</label>
    <label class="check"><input type="checkbox" name="show_on_home" value="1" @checked(old('show_on_home', $category->show_on_home))> Pode aparecer na página inicial</label>
    <label class="check"><input type="checkbox" name="no_ads" value="1" @checked(old('no_ads', $category->no_ads))> Sem anúncios nesta editoria (use para conteúdo restrito pelo Google: armas, drogas, bebidas, apostas, violência gráfica, saúde com promessa de cura)</label>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Ativa (desativada, a página da editoria sai do ar)</label>
    <details class="more"><summary>SEO</summary>
        <div class="field" style="margin-top:10px"><label>Título para o Google</label><input type="text" name="seo_title" value="{{ old('seo_title', $category->seo_title) }}" maxlength="120"></div>
        <div class="field"><label>Descrição para o Google</label><textarea name="seo_description" rows="2" maxlength="300">{{ old('seo_description', $category->seo_description) }}</textarea></div>
    </details>
    <button class="btn" type="submit">Salvar</button>
</form>
@if ($category->exists)
    <form class="card" method="post" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Excluir a editoria {{ $category->name }}?">
        @csrf @method('DELETE')
        <h2>Excluir editoria</h2>
        <p class="help">As notícias desta editoria precisam ir para outra.</p>
        <div class="field" style="margin-top:10px"><label>Mover as notícias para</label><select name="move_to"><option value="">Escolha...</option>@foreach (\App\Models\Category::where('id', '!=', $category->id)->orderBy('name')->get() as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
        <button class="btn btn-danger" type="submit">Excluir</button>
    </form>
@endif
</div>
@endsection
