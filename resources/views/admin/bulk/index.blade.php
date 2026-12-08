@extends('admin.layouts.app')
@section('title', 'Adicionar matérias em massa')
@section('subtitle', 'Cole os links das matérias (um por linha). O portal abre cada página e monta a notícia com título, linha fina, texto, foto de capa e editoria.')
@section('content')
@if (session('bulk_rest'))
    <div class="alert warn">Foram processados {{ $max }} links. Os outros {{ session('bulk_rest') }} já estão na caixa abaixo: clique em <b>Adicionar</b> de novo para continuar.</div>
@endif
@if ($results)
    <div class="card">
        <h2>Resultado</h2>
        <div class="table-wrap" style="margin-top:10px"><table class="t">
            @foreach ($results as $r)
                <tr><td style="width:30px">@if ($r['ok'])<span class="pill pill-green">ok</span>@else<span class="pill pill-red">não</span>@endif</td>
                    <td>@if (! empty($r['post_id']))<a href="{{ route('admin.posts.edit', $r['post_id']) }}">{{ $r['message'] }}</a>@else{{ $r['message'] }}@endif<br><small class="muted">{{ \Illuminate\Support\Str::limit($r['url'], 90) }}</small></td></tr>
            @endforeach
        </table></div>
    </div>
@endif
<div class="split">
<form class="card" id="bulk-form" method="post" action="{{ route('admin.bulk.store') }}">
    @csrf
    <div class="field"><label>Links das matérias</label><textarea name="urls" rows="12" required placeholder="https://agencia.exemplo.gov.br/noticia/123&#10;https://outrosite.com.br/2026/11/materia-exemplo">{{ old('urls') }}</textarea><small>Pode colar quantos links quiser. O portal processa um por vez e mostra o andamento. Links repetidos são pulados; se a matéria já existe, o resultado traz o link para abri-la.</small></div>
    <div class="row-3">
        <div class="field"><label>Editoria</label><select name="category_id"><option value="">A mesma da página de origem</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id') === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="field"><label>Autor no portal</label><select name="user_id"><option value="">Você</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected((int) old('user_id') === $u->id)>{{ $u->name }}</option>@endforeach</select></div>
        <div class="field"><label>Entram como</label><select name="status">@foreach (['draft' => 'Rascunho', 'review' => 'Aguardando revisão', 'published' => 'Publicadas'] as $k => $l)<option value="{{ $k }}" @selected(old('status', 'draft') === $k)>{{ $l }}</option>@endforeach</select></div>
    </div>
    <div class="field"><label>Nome no crédito</label><input type="text" name="credit_name" value="{{ old('credit_name') }}" maxlength="150" placeholder="vazio = nome do site de origem"></div>
    <label class="check"><input type="checkbox" name="download_images" value="1" @checked(old('download_images', true))> Baixar as fotos de capa para o portal</label>
    <label class="check"><input type="checkbox" name="credit_source" value="1" @checked(old('credit_source', true))> Mostrar "Fonte: ..." com link para o original</label>
    <label class="check"><input type="checkbox" name="keep_date" value="1" @checked(old('keep_date'))> Manter a data original da matéria</label>
    <label class="check"><input type="checkbox" name="update_existing" value="1" @checked(old('update_existing'))> Atualizar as que já foram trazidas antes</label>
    <button class="btn" type="button" id="bulk-go" data-endpoint="{{ route('admin.bulk.one') }}">Adicionar</button>
</form>
<div class="card" id="bulk-progress" hidden>
    <h2>Adicionando</h2>
    <p id="bulk-status" class="small"></p>
    <div class="bar" style="height:8px;background:var(--border,#e3e3e3);border-radius:4px;overflow:hidden;margin:8px 0"><span id="bulk-bar" style="display:block;height:100%;width:0;background:var(--primary,#c4170c)"></span></div>
    <div class="table-wrap"><table class="t" id="bulk-rows"></table></div>
</div>
<div class="card">
    <h2>Dicas</h2>
    <ul class="help">
        <li>Funciona com portais em WordPress, com os grandes portais e com sites de governo: o sistema lê os dados que o Google usa (NewsArticle) e o texto principal da página.</li>
        <li>Para acompanhar um site todo dia, cadastre uma <a href="{{ route('admin.sources.index') }}">fonte automática</a>.</li>
        <li>Mais de {{ $max }} links? No servidor, use <code>php artisan portal:importar-links links.txt</code>.</li>
        <li>Use só conteúdo que você tem autorização para reproduzir, com o crédito ligado.</li>
    </ul>
</div>
</div>
@endsection
