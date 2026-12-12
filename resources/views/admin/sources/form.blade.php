@extends('admin.layouts.app')
@section('title', $source->exists ? 'Fonte: '.$source->name : 'Nova fonte automática')
@section('subtitle', 'O portal confere a fonte no intervalo escolhido e traz só as matérias que ainda não tem.')
@section('actions')
    <a class="btn btn-ghost" href="{{ route('admin.sources.index') }}">Voltar</a>
    @if ($source->exists)
        <a class="btn btn-ghost" href="{{ route('admin.sources.test', $source) }}">Testar fonte</a>
        <form method="post" action="{{ route('admin.sources.run', $source) }}" style="display:inline">@csrf<button class="btn">Buscar agora</button></form>
    @endif
@endsection
@section('content')
@if (session('import_errors'))
    <div class="alert warn"><strong>Avisos:</strong><ul>@foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

@if ($test)
    <div class="card">
        <h2>Teste da fonte</h2>
        @if ($test['error'])
            <div class="alert err" style="margin-top:10px">{{ $test['error'] }}</div>
        @elseif (! $test['items'])
            <p class="help">A fonte respondeu, mas nenhuma matéria passou pelos filtros.</p>
        @else
            <p class="help" style="margin-bottom:10px">Próximas matérias (nada foi gravado):</p>
            @foreach ($test['items'] as $i)
                <div class="src-test">
                    @if ($i['image'])<img src="{{ $i['image'] }}" alt="" loading="lazy" referrerpolicy="no-referrer">@endif
                    <div><b>{{ $i['title'] }}</b><small>{{ $i['date_label'] ?: 'sem data' }} · <a href="{{ $i['link'] }}" target="_blank" rel="noopener nofollow">abrir original</a> · {!! $i['imported'] ? '<span class="pill pill-gray">já no portal</span>' : '<span class="pill pill-green">nova</span>' !!}</small></div>
                </div>
            @endforeach
            @if ($test['sample'])
                <h2 style="margin-top:14px">Como a primeira vai ficar</h2>
                @if (! empty($test['sample']['error']))
                    <div class="alert warn" style="margin-top:8px">Não foi possível abrir a matéria: {{ $test['sample']['error'] }}</div>
                @else
                    <p class="help">{{ number_format($test['sample']['chars'], 0, ',', '.') }} caracteres de texto{{ $test['sample']['image'] ? ' · com foto de capa' : ' · sem foto' }}</p>
                    <div class="logline" style="max-height:260px;overflow:auto;font-family:inherit;font-size:13px">{!! \Illuminate\Support\Str::limit(strip_tags((string) $test['sample']['body'], '<p><b><strong><i><em><h2><h3><ul><li><blockquote>'), 1800) !!}</div>
                    <p class="help">Se vier texto que não é da matéria (propaganda, "leia também"), coloque o seletor em <b>Remover da página</b>.</p>
                @endif
            @endif
        @endif
    </div>
@endif

<form class="card" method="post" action="{{ $source->exists ? route('admin.sources.update', $source) : route('admin.sources.store') }}">
    @csrf @if ($source->exists) @method('put') @endif
    <div class="row">
        <div class="field"><label>Nome da fonte</label><input type="text" name="name" value="{{ old('name', $source->name) }}" required maxlength="120" placeholder="Ex.: Agência de notícias do estado"></div>
        <div class="field"><label>Tipo</label><select name="type">@foreach (\App\Models\ImportSource::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('type', $source->type) === $k)>{{ $l }}</option>@endforeach</select></div>
    </div>
    <div class="field"><label>Endereço</label><input type="url" name="url" value="{{ old('url', $source->url) }}" required placeholder="https://site.com.br/feed"><small>Feed: endereço do RSS. WordPress: endereço do site. Mapa do site: endereço do sitemap.xml.</small></div>
    <div class="row-3">
        <div class="field"><label>Editoria</label><select name="category_id"><option value="">A mesma da fonte (cria se não existir)</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id', $source->category_id) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="field"><label>Autor no portal</label><select name="user_id"><option value="">Primeiro administrador</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected((int) old('user_id', $source->user_id) === $u->id)>{{ $u->name }}</option>@endforeach</select></div>
        <div class="field"><label>Entram como</label><select name="status">@foreach (['draft' => 'Rascunho (recomendado)', 'review' => 'Aguardando revisão', 'published' => 'Publicadas direto'] as $k => $l)<option value="{{ $k }}" @selected(old('status', $source->status) === $k)>{{ $l }}</option>@endforeach</select></div>
    </div>
    <div class="row-3">
        <div class="field"><label>Buscar</label><select name="frequency">@foreach (\App\Models\ImportSource::FREQUENCIES as $k => $l)<option value="{{ $k }}" @selected((int) old('frequency', $source->frequency) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="field"><label>Máximo por busca</label><input type="number" name="max_per_run" min="1" max="50" value="{{ old('max_per_run', $source->max_per_run) }}"></div>
        <div class="field"><label>Nome no crédito</label><input type="text" name="credit_name" value="{{ old('credit_name', $source->credit_name) }}" maxlength="150" placeholder="vazio = nome da fonte"></div>
    </div>
    <div class="row">
        <div class="field"><label>Só trazer se tiver as palavras</label><input type="text" name="include_words" value="{{ old('include_words', $source->include_words) }}" placeholder="Ex.: nome da cidade, região, estado"><small>Separe por vírgula. Vazio = todas.</small></div>
        <div class="field"><label>Nunca trazer se tiver</label><input type="text" name="exclude_words" value="{{ old('exclude_words', $source->exclude_words) }}" placeholder="Ex.: patrocinado, horóscopo"></div>
    </div>
    <div class="field"><label>Remover da página (avançado)</label><input type="text" name="remove_selectors" value="{{ old('remove_selectors', $source->remove_selectors) }}" placeholder=".leia-tambem, #newsletter, aside"><small>Partes do site de origem que não devem entrar no texto: <code>.classe</code>, <code>#id</code> ou nome da tag, separados por vírgula.</small></div>
    <label class="check"><input type="checkbox" name="full_text" value="1" @checked(old('full_text', $source->full_text))> Abrir cada matéria e trazer o texto completo <small>Para feeds que só mostram o resumo.</small></label>
    <label class="check"><input type="checkbox" name="download_images" value="1" @checked(old('download_images', $source->download_images))> Baixar a foto de capa para o portal <small>Recomendado: fica no seu servidor, otimizada.</small></label>
    <label class="check"><input type="checkbox" name="credit_source" value="1" @checked(old('credit_source', $source->credit_source))> Mostrar "Fonte: ..." com link para a matéria original</label>
    <label class="check"><input type="checkbox" name="keep_date" value="1" @checked(old('keep_date', $source->keep_date))> Manter a data de publicação original <small>Desmarcado, a matéria entra com a data e hora em que chegou ao portal.</small></label>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $source->exists ? $source->is_active : true))> Fonte ligada (busca sozinha)</label>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px">
        <button class="btn">Salvar</button>
    </div>
</form>
@if ($source->exists)
    <form method="post" action="{{ route('admin.sources.destroy', $source) }}" data-confirm="Excluir esta fonte? As matérias que ela trouxe continuam no portal.">@csrf @method('delete')<button class="btn btn-danger btn-sm">Excluir fonte</button></form>
@endif
@endsection
