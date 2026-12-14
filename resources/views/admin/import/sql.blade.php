@extends('admin.layouts.app')
@section('title', 'Importar backup do banco')
@section('subtitle', 'Arquivo: '.$data['original'])
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.import.index') }}">← Importar matérias</a>@endsection
@section('content')
<div class="card" id="sql-import" data-step-url="{{ route('admin.import.sql.step', $job->id) }}" data-finished="{{ $data['finished'] ? 1 : 0 }}">
    <h2>{{ $data['format'] === 'sistema_antigo' ? 'Sistema antigo (PHP próprio)' : 'WordPress' }} — {{ number_format($data['total'], 0, ',', '.') }} matéria(s) no backup</h2>
    <ul class="help">
        @if ($data['format'] === 'sistema_antigo')
            <li>Entram: editorias, notícias com os blocos de texto, fotos e créditos, vídeos, banners com os links, logos e a equipe. Cada assinatura vira um usuário.</li>
            <li>Leitores cadastrados no site antigo não são migrados. Matérias de teste desativadas ficam de fora.</li>
        @else
            <li>Entram: posts (publicados, rascunhos e agendados), editorias, tags, autores e a imagem destacada.</li>
        @endif
        <li>Fotos: {{ ($data['options']['sem_fotos'] ?? false) ? 'não serão trazidas' : (($data['options']['pasta'] ?? null) ? 'da pasta '.$data['options']['pasta'] : (($data['options']['url'] ?? null) ? 'baixadas de '.$data['options']['url'] : 'baixadas do endereço original')) }}.</li>
        <li>Pode fechar a página e voltar depois: a importação continua de onde parou. Rodar de novo não duplica matérias.</li>
    </ul>
    <div class="bar" style="height:10px;background:var(--border,#e3e3e3);border-radius:5px;overflow:hidden;margin:12px 0"><span data-bar style="display:block;height:100%;width:{{ $data['total'] ? round($data['processed'] / $data['total'] * 100) : 0 }}%;background:var(--primary,#c4170c)"></span></div>
    <p data-status class="small">{{ $data['finished'] ? 'Importação concluída.' : number_format($data['processed'], 0, ',', '.').' de '.number_format($data['total'], 0, ',', '.').' lidas.' }}</p>
    <p data-report class="small muted">Novas: {{ $data['report']['created'] }} · atualizadas: {{ $data['report']['updated'] ?? 0 }} · puladas: {{ $data['report']['skipped'] }} · fotos: {{ $data['report']['images'] }}</p>
    @if (! $data['finished'])<button class="btn" type="button" data-start>{{ $data['processed'] ? 'Continuar importação' : 'Começar importação' }}</button>@endif
    <ul class="help" data-errors>@foreach (array_slice($data['report']['errors'], -20) as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
<form class="card" method="post" action="{{ route('admin.import.sql.destroy', $job->id) }}" data-confirm="Apagar o arquivo do backup do servidor? As matérias já importadas continuam no portal.">
    @csrf @method('DELETE')
    <p class="help">Quando terminar, apague o arquivo do backup do servidor: ele ocupa espaço e tem dados do site antigo.</p>
    <button class="btn btn-ghost">Apagar o arquivo do backup</button>
</form>
@endsection
