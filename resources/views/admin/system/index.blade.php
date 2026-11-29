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
        <p class="help">Use depois de mudar o .env ou se algo não atualizar.</p>
        <form method="post" action="{{ route('admin.system.optimize') }}" style="margin-top:12px">@csrf<button class="btn btn-ghost">Otimizar (cache de rotas e configuração)</button></form>
        <p class="help">Deixa o site mais rápido em produção.</p>
        <h2 style="margin-top:18px">Cron</h2>
        <p class="help">Uma linha no agendador do servidor faz a fila (newsletter), limpeza do "Urgente" e estatísticas funcionarem:</p>
        <pre style="background:var(--bg);padding:10px;border-radius:8px;white-space:pre-wrap;font-size:12px">* * * * * cd {{ base_path() }} && php artisan schedule:run >> /dev/null 2>&1</pre>
    </div>
</div>
@endsection
