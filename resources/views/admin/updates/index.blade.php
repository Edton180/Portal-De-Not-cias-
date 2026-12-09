@extends('admin.layouts.app')
@section('title', 'Atualizações do sistema')
@section('subtitle', 'Quando sai uma versão nova no GitHub, ela aparece aqui. A atualização troca só os arquivos que mudaram, faz backup antes e não mexe nas matérias, fotos, usuários nem configurações.')
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.updates.index', ['verificar' => 1]) }}">Verificar agora</a>@endsection
@section('content')
@php($M = \App\Support\ServerMonitor::class)

@if ($log)
    <div class="card"><h2>Registro da atualização</h2>@foreach ($log as $l)<div class="logline">{{ $l }}</div>@endforeach</div>
@endif

<div class="cards">
    <div class="stat"><span>Versão instalada</span><strong>{{ $check['current'] }}</strong><small>Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</small></div>
    <div class="stat"><span>Última versão publicada</span><strong>{{ $check['latest'] ?: '—' }}</strong><small>@if ($check['published_at']){{ \Illuminate\Support\Carbon::parse($check['published_at'])->timezone(config('app.timezone'))->format('d/m/Y') }}@else conferido {{ \Illuminate\Support\Carbon::parse($check['checked_at'])->diffForHumans() }}@endif</small></div>
    <div class="stat"><span>Situação</span><strong style="font-size:19px">{{ $check['available'] ? 'Atualização disponível' : ($check['error'] ? 'Não foi possível conferir' : 'Sistema atualizado') }}</strong><small>{{ $repo ?: 'repositório não configurado' }}@if ($check['visibility']) · {{ $check['visibility'] }}@endif @if ($check['source'] === 'branch') · código da branch {{ $check['branch'] }}@elseif ($check['source'] === 'release') · release @endif</small></div>
    <div class="stat"><span>Espaço livre</span><strong style="font-size:19px">{{ $M::bytes($disk['free']) }}</strong><small>a atualização precisa de uns 300 MB livres</small></div>
</div>

@if ($check['error'])
    <div class="alert warn">{{ $check['error'] }}</div>
@endif
@if (! $zip)
    <div class="alert err">A extensão zip do PHP não está ativa: ative-a no painel da hospedagem para atualizar pelo painel.</div>
@endif
@if (! $writable)
    <div class="alert err">O PHP não tem permissão para gravar nas pastas do sistema (app, resources, vendor). Ajuste as permissões (755 nas pastas, dono igual ao do PHP) ou atualize pela linha de comando.</div>
@endif

@if ($plan)
    <div class="card" style="border:2px solid var(--p)">
        <h2>Versão {{ $plan['version'] }} pronta para instalar</h2>
        @if (! empty($plan['downgrade']))<div class="alert warn" style="margin-top:10px">Este pacote é de uma versão <b>mais antiga</b> que a instalada. Só continue se souber o que está fazendo.</div>@endif
        <div class="cards" style="margin-top:12px">
            <div class="stat"><span>Arquivos alterados</span><strong>{{ number_format($plan['count_changed'], 0, ',', '.') }}</strong></div>
            <div class="stat"><span>Arquivos novos</span><strong>{{ number_format($plan['count_added'], 0, ',', '.') }}</strong></div>
            <div class="stat"><span>Arquivos removidos</span><strong>{{ number_format($plan['count_removed'], 0, ',', '.') }}</strong></div>
            <div class="stat"><span>Mudanças no banco</span><strong>{{ $plan['count_migrations'] }}</strong><small>só acrescentam; nada é apagado</small></div>
        </div>
        @if ($plan['groups'])<p class="help">Onde muda: @foreach ($plan['groups'] as $g => $n){{ $g }} ({{ $n }})@if (! $loop->last), @endif @endforeach</p>@endif
        @if ($plan['count_kept'])<div class="alert info" style="margin-top:10px">Estes arquivos foram alterados no seu servidor (ex.: pela hospedagem) e <b>vão ficar como estão</b>: {{ implode(', ', $plan['kept']) }}</div>@endif
        <details style="margin:10px 0"><summary>Ver a lista de arquivos</summary>
            <div class="logline" style="max-height:280px;overflow:auto">@foreach (['changed' => 'alterado', 'added' => 'novo', 'removed' => 'removido'] as $k => $l)@foreach ($plan[$k] as $f){{ $l }} · {{ $f }}<br>@endforeach @endforeach
                @if ($plan['count_changed'] + $plan['count_added'] + $plan['count_removed'] > 900)… e mais arquivos (bibliotecas).@endif</div>
        </details>
        <ul class="help">
            <li>Antes de começar: backup do banco e cópia dos arquivos que vão mudar (dá para <b>desfazer</b> depois).</li>
            <li>O site fica em manutenção por alguns segundos e volta sozinho.</li>
            <li>Se algo der errado, tudo volta a como estava automaticamente.</li>
            <li>Nunca são tocados: <code>.env</code>, fotos e vídeos (<code>public/uploads</code>), backups e registros (<code>storage</code>).</li>
        </ul>
        <form method="post" action="{{ route('admin.updates.apply') }}" class="row" style="align-items:flex-end" data-busy="Instalando..." data-confirm="Instalar a versão {{ $plan['version'] }} agora?">
            @csrf
            <input type="hidden" name="dir" value="{{ $plan['dir'] }}">
            <div class="field"><label>Confirme com a sua senha</label><input type="password" name="password" required autocomplete="current-password"></div>
            <div class="field"><button class="btn">Instalar a versão {{ $plan['version'] }}</button></div>
        </form>
    </div>
@elseif ($check['available'])
    <div class="card" style="border:2px solid var(--p)">
        <h2>Nova versão {{ $check['latest'] }} disponível</h2>
        @if ($check['source'] === 'branch')<p class="help">Vem direto do código da branch <b>{{ $check['branch'] }}</b> no GitHub. As bibliotecas do servidor (pasta vendor) são mantidas; se a versão nova trocar bibliotecas, o sistema avisa e pede o pacote pronto da release.</p>@endif
        @if ($check['notes'])<div class="logline" style="font-family:inherit;font-size:13.5px;white-space:pre-wrap;max-height:320px;overflow:auto;margin-top:10px">{{ $check['notes'] }}</div>@endif
        <form method="post" action="{{ route('admin.updates.prepare') }}" style="margin-top:12px" data-busy="Baixando e conferindo...">@csrf<button class="btn" @disabled(! $zip)>Baixar e conferir o que muda</button></form>
        <p class="help">Nada é alterado neste passo: o pacote é baixado, conferido e a lista do que muda aparece antes de você confirmar.</p>
    </div>
@endif

<div class="split">
<div>
    <div class="card">
        <h2>Histórico</h2>
        <div class="table-wrap" style="margin-top:10px"><table class="t">
            <thead><tr><th>Quando</th><th>Versão</th><th>Resultado</th></tr></thead>
            @forelse ($history as $h)
                <tr><td class="nowrap">{{ \Illuminate\Support\Carbon::parse($h['at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}<br><small class="muted">{{ $h['user'] ?? '' }}</small></td>
                    <td class="nowrap">{{ $h['from'] }} → {{ $h['to'] }}</td>
                    <td>@if ($h['ok'])<span class="pill pill-green">ok</span>@else<span class="pill pill-red">não aplicada</span>@endif <small class="muted">{{ $h['detail'] }}</small></td></tr>
            @empty
                <tr><td colspan="3" class="empty">Nenhuma atualização feita por este painel ainda.</td></tr>
            @endforelse
        </table></div>
    </div>

    @if ($rollbacks)
        <form class="card" method="post" action="{{ route('admin.updates.undo') }}" data-confirm="Desfazer a atualização? Os arquivos e o banco voltam a como estavam antes dela (o que foi publicado depois da atualização será perdido).">
            @csrf
            <h2>Desfazer uma atualização</h2>
            <p class="help">Volta os arquivos e o banco de dados para como estavam antes. Use só se a nova versão der problema.</p>
            <div class="row" style="margin-top:10px">
                <div class="field"><label>Atualização</label><select name="file">@foreach ($rollbacks as $r)<option value="{{ $r['file'] }}">{{ $r['from'] }} → {{ $r['to'] }} ({{ $r['created_at'] ? \Illuminate\Support\Carbon::parse($r['created_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') : '' }})</option>@endforeach</select></div>
                <div class="field"><label>Sua senha</label><input type="password" name="password" required autocomplete="current-password"></div>
            </div>
            <button class="btn btn-warn">Desfazer</button>
        </form>
    @endif
</div>

<div>
    <form class="card" method="post" action="{{ route('admin.updates.settings') }}">
        @csrf
        <h2>De onde vêm as atualizações</h2>
        <div class="field" style="margin-top:10px"><label>Repositório no GitHub</label><input type="text" name="repo" value="{{ setting('update.repo') }}" placeholder="{{ config('portal.update_repo') }}"><small>Vazio = o oficial ({{ config('portal.update_repo') }}). Pode colar o endereço completo do GitHub.</small></div>
        <div class="field"><label>Origem das versões</label><select name="channel">
            @foreach (['auto' => 'Automática: a release publicada; sem release, o código da branch principal', 'release' => 'Só releases publicadas (pacote pronto com as bibliotecas)', 'branch' => 'Código da branch (cada envio ao GitHub com versão nova)'] as $k => $l)<option value="{{ $k }}" @selected(setting('update.channel', 'auto') === $k)>{{ $l }}</option>@endforeach
        </select><small>A versão é lida do <code>config/portal.php</code>. Só aparece atualização quando o número da versão sobe.</small></div>
        <div class="field"><label>Branch</label><input type="text" name="branch" value="{{ setting('update.branch') }}" placeholder="vazio = a principal do repositório (main)"></div>
        <div class="field"><label>Token de acesso (só para repositório privado)</label><input type="password" name="token" autocomplete="off" placeholder="{{ $hasToken ? '•••••••• (guardado)' : 'github_pat_...' }}"><small>Repositório <b>público</b>: deixe vazio. Repositório <b>privado</b>: token somente leitura do GitHub (Configurações › Developer settings › Fine-grained tokens › acesso só a este repositório, permissão <i>Contents: Read-only</i>). Fica guardado criptografado.</small>
            @if ($hasToken)<label class="check" style="margin-top:6px"><input type="checkbox" name="remove_token" value="1"> remover o token</label>@endif</div>
        <label class="check"><input type="checkbox" name="auto_check" value="1" @checked(setting('update.auto_check', true))> Conferir a cada 6 horas e avisar por e-mail quando sair versão nova</label>
        <button class="btn">Salvar</button>
    </form>

    <form class="card" method="post" action="{{ route('admin.updates.upload') }}" enctype="multipart/form-data">
        @csrf
        <h2>Atualizar com um pacote</h2>
        <p class="help">Sem acesso ao GitHub? Envie o <code>portal-de-noticias.zip</code> da versão nova. Ele é conferido e a lista do que muda aparece antes de instalar.</p>
        <div class="field" style="margin-top:10px"><input type="file" name="package" accept=".zip" required><small>Limite de envio deste servidor: {{ $maxUpload }}.</small></div>
        <button class="btn btn-ghost">Enviar e conferir</button>
    </form>

    <div class="card">
        <h2>Pela linha de comando</h2>
        <pre style="background:var(--bg);padding:10px;border-radius:8px;white-space:pre-wrap;font-size:12px">php artisan portal:atualizar --verificar
php artisan portal:atualizar
php artisan portal:atualizar --arquivo=portal-de-noticias.zip</pre>
        <p class="help">Sem limite de tempo do navegador (VPS/SSH).</p>
    </div>
</div>
</div>
@endsection
