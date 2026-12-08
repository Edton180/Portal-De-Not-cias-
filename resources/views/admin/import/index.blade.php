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

<form class="card" id="backup-sql" method="post" action="{{ route('admin.import.sql.upload') }}" enctype="multipart/form-data" style="margin-top:18px">
    @csrf
    <h2>Backup do banco de dados (.sql)</h2>
    <p class="help">Para trazer <b>todas</b> as matérias de um site antigo a partir do backup do banco (o arquivo que o phpMyAdmin exporta).
        Hoje são reconhecidos: <b>WordPress</b> (qualquer prefixo de tabela) e o <b>sistema antigo do Portal HS</b>. A importação acontece em etapas, com barra de progresso, sem estourar o tempo da hospedagem.</p>
    @error('sql_file')<div class="alert error">{{ $message }}</div>@enderror
    @if (auth()->user()->hasPermission('system.manage'))
        <div class="card" style="background:var(--bg,#f6f7f9);margin:10px 0" id="importar-tudo">
            <h3 style="margin-top:0">Importar o site antigo de uma vez</h3>
            <p class="help"><b>Como fazer:</b> escolha abaixo o <b>backup do banco (.sql)</b> e o <b>.zip do site antigo</b> (com as fotos), ajuste as opções mais abaixo e clique em <b>Executar importação</b>. O painel envia os arquivos (em partes, aceita vários GB), reconhece o formato, lê as matérias e já começa a importar, sem mais cliques. Deixe esta página aberta até a barra terminar. Se a internet cair, abra de novo e escolha os mesmos arquivos: o envio continua de onde parou.</p>
            <div class="field envio" data-envio data-target="sql_path" data-start="{{ route('admin.import.upload.start') }}" data-base="{{ url('painel/importar/envio') }}">
                <label>1) Backup do banco de dados (.sql, .zip ou .gz)</label>
                <input type="file" accept=".sql,.zip,.gz" data-envio-file>
                <progress value="0" max="100" style="width:100%;display:none" data-envio-bar></progress>
                <small data-envio-status>Nenhum arquivo escolhido. Se o .zip do site tiver o .sql dentro, pode pular este.</small>
            </div>
            <div class="field envio" data-envio data-target="old_folder" data-start="{{ route('admin.import.upload.start') }}" data-base="{{ url('painel/importar/envio') }}">
                <label>2) Arquivos do site antigo (o .zip do public_html, com as fotos)</label>
                <input type="file" accept=".zip" data-envio-file>
                <progress value="0" max="100" style="width:100%;display:none" data-envio-bar></progress>
                <small data-envio-status>Opcional. Sem ele, o sistema tenta baixar as fotos do endereço do site antigo.</small>
            </div>
            <input type="hidden" name="auto" value="0" data-envio-auto>
            <button class="btn" type="button" data-envio-run>Executar importação</button>
            <small data-envio-msg style="display:block;margin-top:6px"></small>
            <details style="margin-top:10px"><summary>Avançado: arquivos que já estão na hospedagem</summary>
                <p class="help">Se o site antigo está na mesma hospedagem, não precisa enviar nada: cole abaixo os caminhos e use o botão <b>Enviar e conferir</b> no fim do formulário.</p>
                <div class="row">
                    <div class="field"><label>Caminho do banco no servidor</label><input type="text" name="sql_path" value="{{ old('sql_path') }}" placeholder="/home/usuario/domains/site.com.br/importacao/banco-antigo.sql">@error('sql_path')<small class="error">{{ $message }}</small>@enderror</div>
                    <div class="field"><label>Pasta ou .zip do site antigo no servidor</label><input type="text" name="old_folder" value="{{ old('old_folder') }}" placeholder="/home/usuario/domains/site.com.br/public_html">
                        <small>O sistema acha sozinho onde estão as fotos (Portal HS: <code>editor/midia</code>; WordPress: <code>wp-content</code>).</small>@error('old_folder')<small class="error">{{ $message }}</small>@enderror</div>
                </div>
            </details>
        </div>
    @else
        <div class="field"><label>Arquivo do backup</label><input type="file" name="sql_file" accept=".sql,.zip,.gz">
            <small>.sql, ou compactado em .zip ou .gz. Limite de envio do servidor: {{ $maxUpload }}.</small></div>
    @endif
    <div class="field"><label>Endereço do site antigo (para baixar as fotos)</label><input type="url" name="old_url" value="{{ old('old_url') }}" placeholder="https://www.sitesantigo.com.br">
        <small>Usado quando a foto não está na pasta acima. O site antigo precisa estar no ar.</small></div>
    <div class="row">
        <div class="field"><label>Editoria quando a matéria não tiver uma</label><select name="category_id">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div class="field"><label>Autor</label><select name="user_id"><option value="">Pelo nome que vier no backup (cria o repórter, se faltar)</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
    </div>
    <div class="field"><label>Importar como</label><select name="status"><option value="published">Publicadas (com a data original)</option><option value="draft">Rascunhos (para revisar antes)</option></select></div>
    <label class="check"><input type="checkbox" name="download_images" value="1" checked> Trazer as fotos</label>
    <label class="check"><input type="checkbox" name="update_existing" value="1"> Atualizar matérias já importadas</label>
    <button class="btn btn-ghost" type="submit">Enviar e conferir (sem começar)</button>
    @if ($jobs->isNotEmpty())
        <h3 style="margin-top:16px">Importações de backup</h3>
        <ul class="help">@foreach ($jobs as $j)@php($d = $j->data())<li><a href="{{ route('admin.import.sql.show', $j->id) }}">{{ $d['original'] }}</a> — {{ $d['format'] === 'portalhs' ? 'Portal HS' : 'WordPress' }}, {{ $d['processed'] }} de {{ $d['total'] }} {{ $d['finished'] ? '(concluída)' : '(em andamento: clique para continuar)' }}</li>@endforeach</ul>
    @endif
</form>
@endsection
