{{-- campos de uma seção da página inicial ($s = seção ou null) --}}
@php($t = $s?->type ?? 'category')
<div class="row-3">
    <div class="field"><label>Tipo de seção</label>
        <select name="type">@foreach (\App\Models\HomeSection::TYPES as $k => $info)<option value="{{ $k }}" @selected($t === $k)>{{ $info['label'] }}</option>@endforeach</select>
    </div>
    <div class="field"><label>Título (opcional)</label><input type="text" name="title" value="{{ $s?->title }}" maxlength="120"></div>
    <div class="field" data-show-when="type:headlines,featured,latest,most_read,category,tag,videos,opinion,live"><label>Quantidade de notícias</label><input type="number" name="options[count]" min="1" max="30" value="{{ $s?->option('count', 5) ?? 5 }}"></div>
</div>
<div class="row-3">
    <div class="field" data-show-when="type:category"><label>Editoria</label><select name="category_id"><option value="">Escolha...</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($s?->category_id == $c->id)>{{ $c->parent_id ? '— ' : '' }}{{ $c->name }}</option>@endforeach</select></div>
    <div class="field" data-show-when="type:tag"><label>Assunto (tag)</label><select name="options[tag]"><option value="">Escolha...</option>@foreach ($tags as $tg)<option value="{{ $tg->slug }}" @selected($s?->option('tag') === $tg->slug)>{{ $tg->name }}</option>@endforeach</select></div>
    <div class="field" data-show-when="type:category,tag"><label>Formato</label><select name="options[style]"><option value="">Padrão da editoria</option>@foreach (\App\Models\HomeSection::STYLES as $k => $l)<option value="{{ $k }}" @selected($s?->option('style') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="field" data-show-when="type:headlines"><label>Formato das manchetes</label><select name="options[style]"><option value="">Igual ao tema</option>@foreach (config('themes.layouts') as $k => $l)<option value="{{ $k }}" @selected($s?->option('style') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="field" data-show-when="type:featured"><label>Colunas</label><select name="options[columns]">@foreach ([2, 3, 4] as $n)<option value="{{ $n }}" @selected((int) $s?->option('columns', 3) === $n)>{{ $n }}</option>@endforeach</select></div>
    <div class="field" data-show-when="type:ad"><label>Posição de anúncio</label><select name="options[position]">@foreach (config('ads.positions') as $k => $p)@if (str_starts_with($k, 'home_') || in_array($k, ['list_inside', 'footer_top'], true))<option value="{{ $k }}" @selected($s?->option('position') === $k)>{{ $p['label'] }}</option>@endif @endforeach</select><small>Cadastre os banners em Anúncios. O carrossel passa todos sozinho.</small></div>
    <div class="field" data-show-when="type:tag"><label>Cor do bloco</label><div class="color-row" data-color><input type="color" value="{{ $s?->option('color', '#0b57d0') ?? '#0b57d0' }}"><input type="text" name="options[color]" value="{{ $s?->option('color') }}"></div></div>
    <div class="field" data-show-when="type:tips,whatsapp,podcast,notifications"><label>Texto da chamada</label><input type="text" name="options[text]" value="{{ $s?->option('text') }}" maxlength="300"></div>
</div>
<div class="field" data-show-when="type:html"><label>Conteúdo</label><textarea name="options[html]" rows="4">{{ $s?->option('html') }}</textarea><small>HTML simples: parágrafos, links, listas e imagens.</small></div>
<label class="check"><input type="checkbox" name="options[hide_title]" value="1" @checked($s?->option('hide_title'))> Esconder o título da seção</label>
