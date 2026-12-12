@extends('admin.layouts.app')
@section('title', 'Monitoramento do servidor')
@section('subtitle', 'Saúde do servidor onde o portal está instalado: espaço, memória, processador, banco, tarefas agendadas e erros. Atualiza sozinho a cada 30 segundos.')
@section('content')
@php
    $M = \App\Support\ServerMonitor::class;
    $tone = fn ($p) => $p === null ? '' : ($p >= 90 ? ' bad' : ($p >= 75 ? ' mid' : ''));
@endphp
<div data-monitor-live="{{ route('admin.monitor.live') }}"></div>

@if ($alerts)
    <div class="alert err"><strong>{{ count($alerts) }} ponto(s) de atenção:</strong><ul>@foreach ($alerts as $a)<li>{{ $a }}</li>@endforeach</ul></div>
@else
    <div class="alert ok">Tudo certo com o servidor. Nenhum alerta.</div>
@endif

<div class="cards">
    <div class="stat">
        <span>Disco</span><strong><b class="mv" data-m="disk_pct">{{ $disk['pct'] ?? '—' }}</b>%</strong>
        <div class="meter"><div class="meter-fill{{ $tone($disk['pct']) }}" data-m="disk_pct" data-bar style="width:{{ $disk['pct'] ?? 0 }}%"></div></div>
        <small><b class="mv" data-m="disk_free">{{ $M::bytes($disk['free']) }}</b> livres de {{ $M::bytes($disk['total']) }}</small>
    </div>
    <div class="stat">
        <span>Memória (RAM)</span><strong><b class="mv" data-m="ram_pct">{{ $mem['pct'] ?? '—' }}</b>%</strong>
        <div class="meter"><div class="meter-fill{{ $tone($mem['pct']) }}" data-m="ram_pct" data-bar style="width:{{ $mem['pct'] ?? 0 }}%"></div></div>
        <small>@if ($mem['total'])<b class="mv" data-m="ram_free">{{ $M::bytes($mem['available']) }}</b> livres de {{ $M::bytes($mem['total']) }}@else não informado pela hospedagem @endif</small>
    </div>
    <div class="stat">
        <span>Processador</span><strong><b class="mv" data-m="cpu_pct">{{ $cpu['pct'] ?? '—' }}</b>%</strong>
        <div class="meter"><div class="meter-fill{{ $tone($cpu['pct']) }}" data-m="cpu_pct" data-bar style="width:{{ $cpu['pct'] ?? 0 }}%"></div></div>
        <small>carga <b class="mv" data-m="load">{{ $cpu['load'] ? implode(' · ', array_map(fn ($l) => number_format($l, 2, ',', ''), $cpu['load'])) : 'não informado' }}</b>{{ $cpu['cores'] ? ' · '.$cpu['cores'].' núcleo(s)' : '' }}</small>
    </div>
    <div class="stat">
        <span>Servidor</span><strong style="font-size:17px;line-height:1.25">{{ $env['type'] }}</strong>
        <small>ligado há {{ $M::duration($cpu['uptime']) }}<br>banco {{ $dbOk ? 'respondendo' : 'FORA DO AR' }} · cron {{ $beat ? $beat->diffForHumans() : 'parado' }}</small>
    </div>
</div>

<div class="split">
<div>
    <div class="card">
        <div class="card-h"><h2>Últimos 7 dias</h2><small class="muted">uma leitura por hora{{ $historyFrom ? ' · desde '.\Illuminate\Support\Carbon::parse($historyFrom)->timezone(config('app.timezone'))->format('d/m H:i') : '' }}</small></div>
        <div class="spark-grid">
            @foreach ($series as $label => $s)
                <div class="spark">
                    <div class="spark-h"><b>{{ $label }}</b><span>{{ $s['last'] ?? '—' }}</span></div>
                    @if ($s)
                        <svg viewBox="0 0 300 60" preserveAspectRatio="none" role="img" aria-label="{{ $label }}: de {{ $s['min'] }} a {{ $s['max'] }}"><polyline points="{{ $s['points'] }}" fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke"/></svg>
                        <small class="muted">mín. {{ $s['min'] }} · máx. {{ $s['max'] }}</small>
                    @else
                        <p class="help">O histórico começa a aparecer depois de algumas horas com o cron ligado.</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="card">
        <h2>Verificação do servidor</h2>
        <div class="table-wrap" style="margin-top:10px"><table class="t kv">
            @foreach ($checks as $c)
                <tr><td style="width:28px">@if ($c['ok'])<span class="pill pill-green">ok</span>@elseif (! empty($c['optional']))<span class="pill pill-gray">opc.</span>@else<span class="pill pill-red">!</span>@endif</td>
                    <th style="width:42%">{{ $c['name'] }}</th><td>{{ $c['value'] }}@if (! $c['ok'] && ! empty($c['hint']))<br><small class="muted">{{ $c['hint'] }}</small>@endif</td></tr>
            @endforeach
        </table></div>
    </div>

    <div class="card">
        <div class="card-h"><h2>Últimos erros registrados</h2>
            @if ($logErrors)
                <form method="post" action="{{ route('admin.monitor.clear-log') }}" data-confirm="Limpar o registro de erros (storage/logs/laravel.log)?">@csrf<button class="btn btn-ghost btn-xs">Limpar registro</button></form>
            @endif
        </div>
        @forelse ($logErrors as $e)
            <div class="logline">{{ $e }}</div>
        @empty
            <p class="help">Nenhum erro registrado.</p>
        @endforelse
    </div>
</div>

<div>
    <div class="card">
        <div class="card-h"><h2>Certificado de segurança (https)</h2><a class="btn btn-ghost btn-xs" href="{{ route('admin.monitor.index', ['ssl' => 1]) }}">Conferir de novo</a></div>
        @if ($ssl['host'] === null)
            <p class="help" style="margin-top:8px">{{ $ssl['error'] }}</p>
        @else
            <div class="table-wrap" style="margin-top:10px"><table class="t kv">
                <tr><th>Domínio</th><td>{{ $ssl['host'] }}</td></tr>
                @if ($ssl['ok'])
                    <tr><th>Situação</th><td>@if ($ssl['valid'] && $ssl['days'] >= 14)<span class="pill pill-green">válido</span>@elseif ($ssl['valid'])<span class="pill pill-amber">vence logo</span>@else<span class="pill pill-red">com problema</span>@endif</td></tr>
                    <tr><th>Vence em</th><td>{{ $ssl['expires_at']?->format('d/m/Y H:i') }}{{ $ssl['days'] !== null ? ' ('.$ssl['days'].' dias)' : '' }}</td></tr>
                    <tr><th>Emitido por</th><td>{{ $ssl['issuer'] ?: '—' }}</td></tr>
                    @if ($ssl['names'])<tr><th>Vale para</th><td>{{ implode(', ', $ssl['names']) }}</td></tr>@endif
                @endif
                <tr><th>Renovação</th><td>@if ($ssl['auto'])<span class="pill pill-green">automática</span>@else<span class="pill pill-amber">não encontrada</span>@endif <small class="muted">{{ $ssl['renewal'] }}</small></td></tr>
            </table></div>
            @if ($ssl['error'])<div class="alert warn" style="margin-top:10px">{{ $ssl['error'] }}</div>@endif
            @if ($sslVps)
                <form method="post" action="{{ route('admin.monitor.ssl') }}" data-confirm="Pedir a renovação do certificado agora? Ela acontece sozinha quando faltam 30 dias; use só se houver problema." style="margin-top:10px">@csrf<button class="btn btn-ghost btn-sm">Renovar agora</button></form>
            @endif
            @if ($sslLog)
                <details style="margin-top:8px"><summary class="small">Últimas renovações</summary>@foreach ($sslLog as $l)<div class="logline">{{ $l }}</div>@endforeach</details>
            @endif
        @endif
    </div>

    <div class="card">
        <h2>Espaço usado pelo portal</h2>
        <div class="table-wrap" style="margin-top:10px"><table class="t kv">
            @foreach ($usage as $k => $v)<tr><th>{{ $k }}</th><td class="nowrap">{{ $M::bytes($v) }}</td></tr>@endforeach
        </table></div>
        <p class="help"><a href="{{ route('admin.backups.index') }}">Gerenciar backups</a></p>
    </div>

    <div class="card">
        <h2>Conteúdo</h2>
        <div class="table-wrap" style="margin-top:10px"><table class="t kv">
            @foreach ($counts as $k => $v)<tr><th>{{ $k }}</th><td>{{ number_format($v, 0, ',', '.') }}</td></tr>@endforeach
        </table></div>
    </div>

    <div class="card">
        <h2>PHP e sistema</h2>
        <div class="table-wrap" style="margin-top:10px"><table class="t kv">
            <tr><th>Sistema operacional</th><td>{{ $env['os'] }}</td></tr>
            <tr><th>Servidor web</th><td>{{ $env['web'] }}</td></tr>
            @foreach ($php as $k => $v)<tr><th>{{ $k }}</th><td>{{ $v }}</td></tr>@endforeach
        </table></div>
    </div>

    <form class="card" method="post" action="{{ route('admin.monitor.settings') }}">
        @csrf
        <h2>Alertas por e-mail</h2>
        <label class="check" style="margin-top:10px"><input type="checkbox" name="email" value="1" @checked(setting('monitor.email', true))> Enviar e-mail quando houver problema <small>No máximo um aviso por dia para cada problema.</small></label>
        <div class="field"><label>Avisar quando o disco passar de</label><select name="disk_alert">@foreach ([70, 75, 80, 85, 90, 95] as $p)<option value="{{ $p }}" @selected((int) setting('monitor.disk_alert', 90) === $p)>{{ $p }}%</option>@endforeach</select></div>
        <div class="field"><label>E-mails que recebem os alertas</label><input type="text" name="alert_to" value="{{ setting('monitor.alert_to') }}" placeholder="vazio = e-mails de aviso da redação"><small>Separe vários por vírgula.</small></div>
        <button class="btn">Salvar</button>
    </form>
</div>
</div>
@endsection
