@extends('admin.layouts.app')
@section('title', 'Importar matérias')
@section('subtitle', 'Traga o arquivo de notícias do site antigo mantendo as datas originais de publicação. Matérias com o mesmo endereço não são duplicadas.')
@section('content')
@if (session('import_errors'))
    <div class="alert warn"><strong>Avisos da importação:</strong><ul>@foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
<div class="split">
<form class="card" method="post" action="{{ route('admin.import.store') }}" enctype="multipart/form-data" data-confirm="Iniciar a importação? Arquivos grandes podem levar alguns minutos.">
    @csrf
    <div class="field"><label>De onde vêm as matérias?</label>
        <label class="check"><input type="radio" name="source" value="wordpress" checked> WordPress (arquivo XML de Ferramentas › Exportar)</label>
        <label class="check"><input type="radio" name="source" value="csv"> Planilha CSV (Excel, Google Planilhas)</label>
        <label class="check"><input type="radio" name="source" value="rss"> Feed RSS do site antigo (traz as matérias mais recentes)</label>
    </div>
    <div class="field" data-show-when="source:wordpress,csv"><label>Arquivo</label><input type="file" name="file" accept=".xml,.csv,.txt"><small>Limite de envio do servidor: {{ $maxUpload }}. Para arquivos maiores, use o comando <code>php artisan portal:import arquivo.xml</code> (veja a documentação).</small></div>
    <div class="field" data-show-when="source:rss"><label>Endereço do feed</label><input type="url" name="rss_url" placeholder="https://sitesantigo.com.br/feed"></div>
    <div class="row">
        <div class="field"><label>Editoria quando a matéria não tiver uma</label><select name="category_id">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select><small>Editorias do arquivo que não existem são criadas.</small></div>
        <div class="field"><label>Autor</label><select name="user_id"><option value="">Pelo nome que vier no arquivo (ou você)</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
    </div>
    <div class="field"><label>Importar como</label><select name="status"><option value="published">Publicadas (com a data original)</option><option value="draft">Rascunhos (para revisar antes)</option></select></div>
    <label class="check"><input type="checkbox" name="download_images" value="1" checked> Baixar as imagens para o portal <small>Recomendado: o site antigo pode sair do ar. Desmarcado, as capas continuam carregando do endereço antigo.</small></label>
    <label class="check"><input type="checkbox" name="update_existing" value="1"> Atualizar matérias já importadas (mesmo endereço)</label>
    <label class="check"><input type="checkbox" name="show_updated" value="1"> Mostrar "Atualizado em" com a data de edição do site antigo</label>
    <button class="btn" type="submit">Importar</button>
</form>
<div class="card">
    <h2>Planilha CSV</h2>
    <p class="help">Primeira linha com os nomes das colunas. Separador vírgula ou ponto e vírgula. Só <b>titulo</b> é obrigatória.</p>
    <pre style="background:var(--bg);padding:10px;border-radius:8px;font-size:12px;white-space:pre-wrap">titulo;subtitulo;chapeu;texto;editoria;tags;data_publicacao;data_atualizacao;imagem;credito_imagem;autor;video;endereco</pre>
    <ul class="help">
        <li><b>data_publicacao</b>: 31/05/2019 14:30 ou 2019-05-31 14:30</li>
        <li><b>texto</b>: HTML ou texto com linha em branco entre parágrafos</li>
        <li><b>imagem</b>: link da imagem de capa</li>
        <li><b>video</b>: link do YouTube</li>
        <li><b>endereco</b>: o final do link antigo, para manter o mesmo endereço</li>
    </ul>
    <h2 style="margin-top:14px">Depois de importar</h2>
    <p class="help">Confira algumas matérias, monte o menu e a página inicial e envie o novo mapa do site ({{ route('sitemap') }}) ao Google Search Console.</p>
</div>
</div>
@endsection
