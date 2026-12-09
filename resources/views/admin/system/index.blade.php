@extends('admin.layouts.app')
@section('title', 'Sistema')
@section('subtitle', 'Versões, servidor e manutenção. Só o super admin vê esta tela.')
@section('content')
<div class="split">
    <div class="table-wrap"><table class="t">
        @foreach ($info as $k => $val)<tr><th style="width:40%">{{ $k }}</th><td>{{ $val }}</td></tr>@endforeach
        <tr><th>Tarefas na fila</th><td>{{ $jobs }}</td></tr>
        <tr><th>Tarefas com falha</th><td>{{ $failed }}</td></tr>
    </table></div>
    <div class="card">
        <h2>Manutenção</h2>
        <form method="post" action="{{ route('admin.system.clear') }}" style="margin-top:12px">@csrf<button class="btn btn-ghost">Limpar caches</button></form>
        <p class="help">Limpa só os caches (configuração, rotas, telas e dados temporários), que o sistema recria sozinho. Matérias, fotos, banco de dados e configurações não são tocados. Use depois de mudar o .env ou se algo não atualizar.</p>
        <form method="post" action="{{ route('admin.system.clear-temp') }}" style="margin-top:12px">@csrf<button class="btn btn-ghost">Limpar arquivos temporários ({{ $temp }})</button></form>
        <p class="help">Apaga envios de backup incompletos com mais de 24 h, logs com mais de 14 dias e telas compiladas. Nunca apaga o conteúdo do site.</p>
        <form method="post" action="{{ route('admin.system.optimize') }}" style="margin-top:12px">@csrf<button class="btn btn-ghost">Otimizar (cache de rotas e configuração)</button></form>
        <p class="help">Deixa o site mais rápido em produção.</p>
        <h2 style="margin-top:18px">Cron</h2>
        <p class="help">Uma linha no agendador do servidor faz a fila (newsletter), limpeza do "Urgente" e estatísticas funcionarem:</p>
        <pre style="background:var(--bg);padding:10px;border-radius:8px;white-space:pre-wrap;font-size:12px">{{ $cron['linha'] }}</pre>
        @if ($cron['nota'])<p class="help">{{ $cron['nota'] }}</p>@endif
    </div>
</div>
<div class="card" style="margin-top:16px">
    <h2>Envio de backup do site antigo: compatibilidade deste servidor {!! $envio['ok'] ? '✅' : '⚠️' !!}</h2>
    <div class="table-wrap"><table class="t">
        @foreach ($envio['linhas'] as $l)<tr><th style="width:40%">{{ $l[0] }}</th><td>{{ $l[2] ? '✔' : '✖' }} {{ $l[1] }}</td></tr>@endforeach
    </table></div>
    <p class="help">O arquivo é enviado em partes pequenas e retomável, por isso funciona na Hostinger, cPanel, VPS e no computador, mesmo com limite de upload baixo.</p>
</div>
@endsection
