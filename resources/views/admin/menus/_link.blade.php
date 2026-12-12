{{-- campos de destino do item: editoria, página ou link --}}
@php($type = $item?->category_id ? 'category' : ($item?->page_id ? 'page' : ($item ? 'url' : 'category')))
<div class="row-3">
    <div class="field"><label>Leva para</label>
        <select name="link_type">
            <option value="category" @selected($type === 'category')>Uma editoria</option>
            <option value="page" @selected($type === 'page')>Uma página</option>
            <option value="url" @selected($type === 'url')>Um link</option>
        </select>
    </div>
    <div class="field" data-show-when="link_type:category"><label>Editoria</label><select name="category_id"><option value="">Escolha...</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($item?->category_id == $c->id)>{{ $c->parent_id ? '— ' : '' }}{{ $c->name }}</option>@endforeach</select></div>
    <div class="field" data-show-when="link_type:page"><label>Página</label><select name="page_id"><option value="">Escolha...</option>@foreach ($pages as $p)<option value="{{ $p->id }}" @selected($item?->page_id == $p->id)>{{ $p->title }}</option>@endforeach</select></div>
    <div class="field" data-show-when="link_type:url"><label>Link</label><input type="text" name="url" value="{{ $item?->url }}" placeholder="https://... ou /videos"></div>
</div>
<div class="row-3">
    <div class="field"><label>Texto da aba</label><input type="text" name="label" value="{{ $item?->label }}" maxlength="80" placeholder="Em branco = nome da editoria/página"></div>
    <div class="field"><label>Dentro de (submenu)</label><select name="parent_id"><option value="">Nenhum (aba principal)</option>@foreach ($items as $p)@if ($p->id !== $item?->id)<option value="{{ $p->id }}" @selected($item?->parent_id == $p->id)>{{ $p->label }}</option>@endif @endforeach</select></div>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="new_tab" value="1" @checked($item?->new_tab)> Abrir em outra aba</label></div>
</div>
