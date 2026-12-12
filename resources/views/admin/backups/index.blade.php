@extends('admin.layouts.app')
@section('title', 'Backups')
@section('subtitle', 'Cópias de segurança do portal inteiro ou só das matérias. Crie, agende, baixe e restaure — funciona em VPS, cPanel e localhost.')
@section('content')
@php($M = \App\Support\ServerMonitor::class)
@if (! $available)
    <div class="alert err"><strong>A extensão zip do PHP não está ativa.</strong> Ative-a no painel da hospedagem (cPanel › Selecionar versão do PHP › Extensões › zip; Hostinger: Configuração do PHP › Extensões › zip) ou instale o pacote <code>php-zip</code> no servidor.</div>
@endif
@if (! $cron || $cron->lt(now()->subMinutes(5)))
    <div class="alert warn">O agendador (cron) não está rodando: o backup automático só funciona com ele. Veja a linha para cadastrar em <a href="{{ route('admin.system.index') }}">Sistema</a>.</div>
@endif

<div class="cards">
    <div class="stat"><span>Último backup</span><strong style="font-size:19px">{{ isset($backups[0]) ? $backups[0]['created_at']->format('d/m/Y H:i') : '—' }}</strong><small>{{ isset($backups[0]) ? $backups[0]['label'] : 'nenhum backup ainda' }}</small></div>
    <div class="stat"><span>Backups guardados</span><strong>{{ count($backups) }}</strong><small>{{ $M::bytes($total) }} no total</small></div>
    <div class="stat"><span>Espaço livre no servidor</span><strong style="font-size:19px">{{ $M::bytes($disk['free']) }}</strong><small>{{ $disk['pct'] !== null ? $disk['pct'].'% do disco usado' : 'não informado pela hospedagem' }}</small></div>
    <div class="stat"><span>Backup automático</span><strong style="font-size:19px">{{ ['off' => 'Desligado', 'daily' => 'Todo dia', 'weekly' => 'Toda semana'][setting('backup.auto', 'off')] ?? 'Desligado' }}</strong><small>@if (setting('backup.auto', 'off') !== 'off')às {{ str_pad((string) setting('backup.hour', 3), 2, '0', STR_PAD_LEFT) }}h · guarda {{ setting('backup.keep', 7) }}@else ligue ao lado @endif</small></div>
</div>

<div class="split">
<div>
    <form class="card" method="post" action="{{ route('admin.backups.store') }}" data-confirm="Criar o backup agora? Em portais grandes pode levar alguns minutos.">
        @csrf
        <h2>Fazer backup agora</h2>
        <div class="row" style="margin-top:10px">
            <div class="field"><label>O que copiar</label><select name="type">@foreach ($types as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label>Anotação (opcional)</label><input type="text" name="note" maxlength="120" placeholder="Ex.: antes de trocar o tema"></div>
        </div>
        <ul class="help" style="margin:0 0 12px">
            <li><b>Completo</b>: banco de dados inteiro (matérias, usuários, anúncios, configurações) + todas as imagens. Use para mudar de servidor.</li>
            <li><b>Só o banco</b>: rápido e pequeno, sem as imagens.</li>
            <li><b>Só as matérias</b>: notícias, editorias, tags e as imagens delas. Ao restaurar, <u>junta</u> com o que já existe — serve até para levar as matérias para outro portal.</li>
            <li><b>Só as imagens</b>: a pasta de imagens enviadas.</li>
        </ul>
        <button class="btn" @disabled(! $available)>Criar backup</button>
    </form>

    <div class="card">
        <div class="card-h"><h2>Backups guardados</h2><small class="muted">pasta protegida: {{ str_replace(base_path().DIRECTORY_SEPARATOR, '', $dir) }}</small></div>
        <div class="table-wrap"><table class="t">
            <thead><tr><th>Data</th><th>Tipo</th><th class="hide-sm">Conteúdo</th><th>Tamanho</th><th></th></tr></thead>
            @forelse ($backups as $b)
                <tr>
                    <td class="nowrap">{{ $b['created_at']->format('d/m/Y H:i') }}<br><small class="muted">{{ $b['auto'] ? 'automático' : 'manual' }}{{ $b['note'] ? ' · '.$b['note'] : '' }}</small></td>
                    <td><span class="pill {{ ['completo' => 'pill-blue', 'banco' => 'pill-purple', 'materias' => 'pill-green', 'imagens' => 'pill-amber'][$b['type']] ?? 'pill-gray' }}">{{ $b['label'] }}</span></td>
                    <td class="hide-sm small muted">@php($c = $b['counts'])
                        @if (isset($c['posts'])){{ number_format($c['posts'], 0, ',', '.') }} matérias · {{ number_format(array_sum(array_filter($c, 'is_int')), 0, ',', '.') }} registros @endif
                        @if (isset($c['matérias'])){{ number_format($c['matérias'], 0, ',', '.') }} matérias @endif
                        @if (isset($c['arquivos de imagem'])) · {{ number_format($c['arquivos de imagem'], 0, ',', '.') }} imagens @endif
                    </td>
                    <td class="nowrap">{{ $M::bytes($b['size']) }}</td>
                    <td class="actions"><div class="bk-actions">
                        @if (auth()->user()->hasPermission('system.manage'))
                        <a class="btn btn-ghost btn-xs" href="{{ route('admin.backups.download', $b['file']) }}">Baixar</a>
                        <button type="button" class="btn btn-warn btn-xs" data-restore="{{ route('admin.backups.restore', $b['file']) }}" data-type="{{ $b['type'] }}" data-label="{{ $b['label'] }} de {{ $b['created_at']->format('d/m/Y H:i') }}">Restaurar</button>
                        @endif
                        <form method="post" action="{{ route('admin.backups.destroy', $b['file']) }}" style="display:inline" data-confirm="Apagar este backup para sempre?">@csrf @method('delete')<button class="btn btn-danger btn-xs">Apagar</button></form></div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Nenhum backup ainda. Faça o primeiro acima.</td></tr>
            @endforelse
        </table></div>
    </div>

    <form class="card" method="post" action="" data-restore-form hidden>
        @csrf
        <h2>Restaurar <span data-restore-label></span></h2>
        <div class="alert warn" data-restore-warn-full style="margin-top:10px"><b>Atenção:</b> o banco de dados atual será <b>substituído</b> pelo do backup (matérias, usuários, anúncios e configurações voltam a como estavam). Antes de começar o sistema faz sozinho uma cópia do banco atual, para você poder desfazer.</div>
        <div class="alert info" data-restore-warn-posts style="margin-top:10px">As matérias do backup serão <b>juntadas</b> às atuais: as que têm o mesmo endereço são atualizadas, as outras são criadas. Nada é apagado.</div>
        <label class="check" data-restore-key><input type="checkbox" name="use_key" value="1"> Usar a chave do sistema (APP_KEY) que veio no backup <small>Marque ao mudar de servidor, para a senha do e-mail continuar funcionando.</small></label>
        <div class="field"><label>Confirme com a sua senha</label><input type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn btn-warn">Restaurar agora</button> <button type="button" class="btn btn-ghost" data-restore-cancel>Cancelar</button>
    </form>
</div>

<div>
    <form class="card" method="post" action="{{ route('admin.backups.schedule') }}">
        @csrf
        <h2>Backup automático</h2>
        <div class="field" style="margin-top:10px"><label>Frequência</label><select name="auto">@foreach (['off' => 'Desligado', 'daily' => 'Todo dia', 'weekly' => 'Uma vez por semana (domingo)'] as $k => $l)<option value="{{ $k }}" @selected(setting('backup.auto', 'off') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="field"><label>Tipo</label><select name="auto_type">@foreach (['completo' => 'Completo (banco + imagens)', 'banco' => 'Só o banco de dados', 'materias' => 'Só as matérias'] as $k => $l)<option value="{{ $k }}" @selected(setting('backup.auto_type', 'banco') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="row">
            <div class="field"><label>Horário</label><select name="hour">@for ($h = 0; $h < 24; $h++)<option value="{{ $h }}" @selected((int) setting('backup.hour', 3) === $h)>{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}:00</option>@endfor</select></div>
            <div class="field"><label>Guardar os últimos</label><input type="number" name="keep" min="1" max="60" value="{{ setting('backup.keep', 7) }}"></div>
        </div>
        <label class="check"><input type="checkbox" name="notify" value="1" @checked(setting('backup.notify', true))> Avisar por e-mail se o backup automático falhar</label>
        <button class="btn">Salvar</button>
        <p class="help">Os mais antigos são apagados sozinhos. Backups manuais nunca são apagados automaticamente.</p>
    </form>

    @if (auth()->user()->hasPermission('system.manage'))
    <form class="card" method="post" action="{{ route('admin.backups.upload') }}" enctype="multipart/form-data">
        @csrf
        <h2>Enviar um backup</h2>
        <p class="help">Para restaurar um backup baixado antes ou vindo de outro servidor.</p>
        <div class="field" style="margin-top:10px"><input type="file" name="file" accept=".zip" required><small>Limite de envio deste servidor: {{ $maxUpload }}. Arquivo maior? Envie por FTP/Gerenciador de arquivos para <code>{{ str_replace(base_path().DIRECTORY_SEPARATOR, '', $dir) }}</code> — ele aparece na lista.</small></div>
        <button class="btn btn-ghost">Enviar</button>
    </form>
    @endif

    <div class="card">
        <h2>Pela linha de comando</h2>
        <pre style="background:var(--bg);padding:10px;border-radius:8px;white-space:pre-wrap;font-size:12px">php artisan portal:backup completo
php artisan portal:backup materias
php artisan portal:restaurar arquivo.zip</pre>
        <p class="help">Sem limite de tempo do navegador — ideal para portais muito grandes (VPS/SSH).</p>
    </div>
</div>
</div>

@endsection
