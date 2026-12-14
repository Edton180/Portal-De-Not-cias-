<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use App\Mail\SimpleMail;
use App\Models\Category;
use App\Models\ImportSource;
use App\Models\Post;
use App\Models\User;
use App\Services\BackupService;
use App\Services\Importer;
use App\Services\LimpezaFotos;
use App\Services\Legado\PastaAntiga;
use App\Services\Legado\SistemaAntigoImporter;
use App\Services\Legado\SqlDumpReader;
use App\Services\MediaService;
use App\Services\SourceImporter;
use App\Services\UpdateService;
use App\Support\MailConfig;
use App\Support\ServerMonitor;
use App\Support\Settings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('portal:breaking-cleanup', function (): int {
    $n = Post::where('is_breaking', true)->whereNotNull('breaking_until')->where('breaking_until', '<', now())->update(['is_breaking' => false]);
    $this->info("{$n} notícia(s) saíram da faixa Urgente.");

    return 0;
})->purpose('Tira da faixa "Urgente" as notícias cujo prazo acabou');

Artisan::command('portal:prune-stats {days=400}', function (int $days): int {
    $limit = now()->subDays($days)->toDateString();
    $a = DB::table('post_views_daily')->where('day', '<', $limit)->delete();
    $b = DB::table('ad_stats_daily')->where('day', '<', $limit)->delete();
    $this->info("Removidos {$a} registros de leitura e {$b} de anúncios anteriores a {$limit}.");

    return 0;
})->purpose('Apaga estatísticas diárias muito antigas');

// Importação grande pela linha de comando (sem limite de envio do navegador)
Artisan::command('portal:import {arquivo} {--tipo=} {--editoria=} {--autor=} {--baixar-imagens} {--atualizar} {--rascunho} {--mostrar-atualizacao}', function (Importer $importer): int {
    $file = (string) $this->argument('arquivo');
    $tipo = (string) ($this->option('tipo') ?: (str_ends_with(strtolower($file), '.csv') ? 'csv' : (str_starts_with($file, 'http') ? 'rss' : 'wordpress')));
    if ($tipo !== 'rss' && ! is_file($file)) {
        $this->error('Arquivo não encontrado: '.$file);

        return 1;
    }
    $importer->options([
        'category_id' => $this->option('editoria') ? Category::where('slug', $this->option('editoria'))->value('id') : null,
        'user_id' => $this->option('autor') ? User::where('email', $this->option('autor'))->value('id') : null,
        'download_images' => (bool) $this->option('baixar-imagens'),
        'update_existing' => (bool) $this->option('atualizar'),
        'show_updated' => (bool) $this->option('mostrar-atualizacao'),
        'status' => $this->option('rascunho') ? 'draft' : 'published',
    ]);
    $r = match ($tipo) {
        'csv' => $importer->csv($file), 'rss' => $importer->rss($file), default => $importer->wordpress($file)
    };
    $this->info("Novas: {$r['created']} · atualizadas: {$r['updated']} · puladas: {$r['skipped']} · imagens: {$r['images']}");
    foreach (array_slice($r['errors'], 0, 30) as $e) {
        $this->warn($e);
    }

    return 0;
})->purpose('Importa matérias de WordPress (XML), CSV ou RSS mantendo as datas originais');

// Tira a segunda cópia das fotos repetidas nas matérias importadas do site antigo (veja docs/fotos-duplicadas.md).
Artisan::command('portal:limpar-fotos-duplicadas
    {--aplicar : grava a limpeza (sem isto é só uma SIMULAÇÃO, que não muda nada)}
    {--confirmo-backup : confirmo que já baixei o backup do banco e dos arquivos na Hostinger}
    {--desfazer= : código de uma limpeza aplicada, para devolver o texto original}
    {--lote=40 : matérias por rodada}
    {--id= : examina só a matéria com este número}', function (LimpezaFotos $limpeza): int {
    sem_limite_de_tempo(0);
    aumentar_memoria('512M');
    if ($codigo = (string) $this->option('desfazer')) {
        try {
            $r = $limpeza->desfazer($codigo);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return 1;
        }
        $this->info("Texto original devolvido em {$r['restauradas']} matéria(s); {$r['ignoradas']} ignorada(s) (editadas depois da limpeza).");

        return 0;
    }
    $aplicar = (bool) $this->option('aplicar');
    if ($aplicar && ! $this->option('confirmo-backup')) {
        $this->error('Para aplicar, baixe antes o backup do banco e dos arquivos na Hostinger e rode de novo com --confirmo-backup.');

        return 1;
    }
    try {
        $rodada = $limpeza->nova($aplicar ? 'aplicar' : 'simulacao');
    } catch (\Throwable $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info(($aplicar ? 'APLICANDO' : 'SIMULAÇÃO (nada será alterado)').' — rodada '.$rodada);
    do {
        $rel = $limpeza->passo($rodada, max(1, (int) $this->option('lote')), $this->option('id') ? (int) $this->option('id') : null);
    } while (! $rel['fim']);
    $this->table(['Matérias examinadas', 'Com foto repetida', $aplicar ? 'Fotos removidas' : 'Fotos que seriam removidas', 'Não confirmadas', 'Conflitos'], [[$rel['examinadas'], $rel['com_duplicacao'], $rel['fotos_removidas'], $rel['nao_confirmadas'], $rel['conflitos']]]);
    foreach (array_slice($rel['exemplos'], 0, 5) as $e) {
        $this->line("  #{$e['id']} {$e['titulo']} — {$e['fotos_removidas']} foto(s)");
    }
    $this->info('Relatório: storage/app/limpeza-fotos/'.$rodada.'/relatorio.json'.($aplicar ? ' · para desfazer: --desfazer='.$rodada : ''));

    return 0;
})->purpose('Tira a segunda cópia das fotos repetidas nas matérias importadas (simulação por padrão)');

// Migração do sistema antigo (PHP próprio) (PHP próprio): editorias, notícias com fotos, banners, equipe e logos.
Artisan::command('portal:importar-sistema-antigo {sql : arquivo .sql exportado do phpMyAdmin}
    {--pasta= : pasta do site antigo no servidor, ou o .zip dele (onde ficam editor/midia e img)}
    {--url= : endereço do site antigo, para baixar as fotos quando a pasta não existe (ex.: https://meusite.com.br)}
    {--autor= : e-mail de quem assina as matérias "Meu Portal" (padrão: o super admin)}
    {--limite= : importa só esta quantidade (teste)}
    {--a-partir-de= : começa da notícia com este número (continuar de onde parou)}
    {--rascunho : importa como rascunho em vez de publicada}
    {--atualizar : atualiza as que já foram importadas}
    {--sem-fotos} {--sem-banners} {--sem-equipe} {--sem-logos}', function (MediaService $media): int {
    sem_limite_de_tempo(0);
    aumentar_memoria('1024M');
    // só uma migração por vez (o cron da Hostinger pode chamar de novo enquanto a anterior ainda roda)
    $lock = fopen(storage_path('app/importar-sistema-antigo.lock'), 'c');
    if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
        $this->warn('A migração já está rodando. Acompanhe pelo log.');

        return 0;
    }
    $sql = (string) $this->argument('sql');
    if (! is_file($sql)) {
        $this->error('Arquivo não encontrado: '.$sql);

        return 1;
    }
    $pasta = (string) $this->option('pasta');
    if ($pasta !== '' && ! ($achada = PastaAntiga::open($pasta, 'editor/midia'))) {
        $this->warn('Não achei editor/midia em '.$pasta.'. As fotos serão baixadas de --url, se informado.');
    } elseif ($pasta !== '') {
        $this->info('Fotos do site antigo: '.$achada->describe());
    }
    if ($pasta === '' && ! $this->option('url') && ! $this->option('sem-fotos')) {
        $this->warn('Sem --pasta e sem --url: as notícias entram sem fotos.');
    }
    $importer = new SistemaAntigoImporter(new SqlDumpReader($sql), $media, [
        'pasta' => $pasta ?: null,
        'url' => $this->option('url') ?: null,
        'autor' => $this->option('autor') ? User::where('email', $this->option('autor'))->value('id') : null,
        'status' => $this->option('rascunho') ? 'draft' : 'published',
        'atualizar' => (bool) $this->option('atualizar'),
        'sem_fotos' => (bool) $this->option('sem-fotos'),
        'limite' => $this->option('limite') ? (int) $this->option('limite') : null,
        'a_partir_de' => $this->option('a-partir-de') ? (int) $this->option('a-partir-de') : null,
    ]);
    $importer->onLog(fn (string $m) => $this->line($m));

    $this->info('1/5 Editorias e regiões...');
    $importer->categories();
    if (! $this->option('sem-equipe')) {
        $this->info('2/5 Equipe (só administradores do site antigo; leitores não são migrados)...');
        $importer->users();
    }
    if (! $this->option('sem-logos') && ! $this->option('sem-fotos')) {
        $this->info('3/5 Logos...');
        $importer->logos();
    }
    if (! $this->option('sem-banners') && ! $this->option('sem-fotos')) {
        $this->info('4/5 Banners...');
        $importer->banners();
    }
    $this->info('5/5 Notícias (pode levar bastante tempo com fotos)...');
    $importer->posts();
    Cache::flush();

    $r = $importer->report();
    $this->info("Editorias novas: {$r['categorias']} · notícias: {$r['noticias']} · puladas: {$r['puladas']} · fotos: {$r['fotos']} · fotos não achadas: {$r['fotos_faltando']} · banners: {$r['banners']} · equipe: {$r['usuarios']} · matérias de teste ignoradas: {$r['testes']}");
    foreach (array_slice($r['erros'], 0, 40) as $e) {
        $this->warn($e);
    }

    return 0;
})->purpose('Migra o site antigo (PHP próprio) (banco .sql e fotos) para este portal');

// ---------------------------------------------------------------- 1.1: backup, monitoramento e fontes automáticas

Artisan::command('portal:backup {tipo=completo} {--nota=}', function (BackupService $backups): int {
    $tipo = (string) $this->argument('tipo');
    if (! isset(BackupService::TYPES[$tipo])) {
        $this->error('Tipos: '.implode(', ', array_keys(BackupService::TYPES)));

        return 1;
    }
    $this->info('Criando backup '.$tipo.'...');
    $file = $backups->create($tipo, ['note' => (string) $this->option('nota')]);
    $this->info('Pronto: '.$backups->directory().DIRECTORY_SEPARATOR.$file.' ('.ServerMonitor::bytes((int) filesize($backups->path($file))).')');

    return 0;
})->purpose('Cria um backup: completo, banco, materias ou imagens');

Artisan::command('portal:restaurar {arquivo} {--usar-chave} {--sim}', function (BackupService $backups): int {
    $arquivo = (string) $this->argument('arquivo');
    $path = is_file($arquivo) ? $arquivo : $backups->path($arquivo);
    $m = $backups->manifest($path);
    if (! $m) {
        $this->error('Não é um backup do Portal de Notícias.');

        return 1;
    }
    $this->line("Backup {$m['type']} de {$m['created_at']} ({$m['site']}).");
    if (in_array($m['type'], ['completo', 'banco'], true)) {
        $this->warn('O banco de dados atual será SUBSTITUÍDO (uma cópia dele é feita antes).');
    }
    if (! $this->option('sim') && ! $this->confirm('Restaurar agora?')) {
        return 1;
    }
    $r = $backups->restore($path, ['use_key' => (bool) $this->option('usar-chave')]);
    foreach ($r as $k => $v) {
        $this->line(" · {$k}: {$v}");
    }
    $this->info('Restaurado.');

    return 0;
})->purpose('Restaura um backup (arquivo .zip ou nome na pasta de backups)');

Artisan::command('portal:backup-agendado {--agora}', function (BackupService $backups): int {
    $mode = (string) setting('backup.auto', 'off');
    if ($mode === 'off' && ! $this->option('agora')) {
        return 0;
    }
    $last = collect($backups->list())->firstWhere('auto', true);
    $due = $this->option('agora') || (
        (int) now()->format('G') === (int) setting('backup.hour', 3)
        && (! $last || $last['created_at']->lt(now()->subHours($mode === 'weekly' ? 160 : 20)))
        && ($mode !== 'weekly' || now()->isSunday())
    );
    if (! $due) {
        return 0;
    }
    try {
        $file = $backups->create((string) setting('backup.auto_type', 'banco'), ['auto' => true, 'note' => 'automático']);
        $removed = $backups->prune((int) setting('backup.keep', 7));
        $this->info("Backup automático: {$file} ({$removed} antigo(s) apagado(s)).");
    } catch (Throwable $e) {
        report($e);
        if (setting('backup.notify', true) && ($to = MailConfig::notifyList())) {
            try {
                MailConfig::apply();
                Mail::to($to)->send(new SimpleMail(
                    subjectLine: 'Falha no backup automático · '.setting('site.name'),
                    heading: 'O backup automático não foi feito',
                    details: ['Erro' => Str::limit($e->getMessage(), 300), 'Quando' => now()->format('d/m/Y H:i')],
                    buttonText: 'Abrir Backups',
                    buttonUrl: route('admin.backups.index'),
                ));
            } catch (Throwable) {
            }
        }

        return 1;
    }

    return 0;
})->purpose('Faz o backup automático no horário configurado no painel');

Artisan::command('portal:monitor', function (): int {
    DB::table('server_metrics')->insert(ServerMonitor::snapshot());
    DB::table('server_metrics')->where('created_at', '<', now()->subDays(30))->delete();
    Cache::forget('monitor.alert_count');
    $alerts = ServerMonitor::alerts();
    foreach ($alerts as $a) {
        $this->warn($a);
    }
    if ($alerts && setting('monitor.email', true)) {
        // um e-mail por dia para cada conjunto de problemas
        $key = 'monitor.mail.'.md5(implode('|', array_map(fn ($a) => Str::before($a, ':'), $alerts))).'.'.now()->toDateString();
        $custom = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) setting('monitor.alert_to')) ?: []), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
        $to = $custom ?: MailConfig::notifyList();
        if ($to && ! Cache::has($key)) {
            try {
                MailConfig::apply();
                $details = [];
                foreach ($alerts as $i => $a) {
                    $details['Alerta '.($i + 1)] = $a;
                }
                Mail::to($to)->send(new SimpleMail(
                    subjectLine: 'Atenção no servidor · '.setting('site.name'),
                    heading: count($alerts).' ponto(s) de atenção no servidor do portal',
                    details: $details,
                    buttonText: 'Abrir o monitoramento',
                    buttonUrl: route('admin.monitor.index'),
                ));
                Cache::put($key, true, now()->addDay());
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
    $this->info('Leitura gravada. '.count($alerts).' alerta(s).');

    return 0;
})->purpose('Grava a leitura do servidor (disco, memória, carga) e avisa por e-mail se houver problema');

Artisan::command('portal:fontes {--fonte=} {--todas}', function (SourceImporter $importer): int {
    $query = ImportSource::query();
    if ($id = $this->option('fonte')) {
        $query->whereKey($id);
    }
    foreach ($query->get() as $source) {
        if (! $this->option('fonte') && ! $this->option('todas') && ! $source->isDue()) {
            continue;
        }
        $r = $importer->run($source);
        $this->info("{$source->name}: {$r['created']} nova(s), {$r['skipped']} pulada(s)");
        foreach (array_slice($r['errors'], 0, 5) as $e) {
            $this->warn('  '.$e);
        }
    }

    return 0;
})->purpose('Busca matérias novas nas fontes automáticas cujo intervalo venceu');

Artisan::command('portal:importar-links {arquivo} {--editoria=} {--autor=} {--publicar} {--credito=}', function (SourceImporter $importer): int {
    $file = (string) $this->argument('arquivo');
    if (! is_file($file)) {
        $this->error('Arquivo não encontrado: '.$file);

        return 1;
    }
    preg_match_all('#https?://[^\s<>"\']+#i', (string) file_get_contents($file), $m);
    $urls = array_values(array_unique($m[0]));
    $this->info(count($urls).' link(s).');
    $options = [
        'category_id' => $this->option('editoria') ? Category::where('slug', $this->option('editoria'))->value('id') : null,
        'user_id' => $this->option('autor') ? User::where('email', $this->option('autor'))->value('id') : User::orderBy('id')->value('id'),
        'status' => $this->option('publicar') ? 'published' : 'draft',
        'download_images' => true, 'credit_source' => true, 'credit_name' => $this->option('credito'), 'keep_date' => true,
    ];
    $bar = $this->output->createProgressBar(count($urls));
    $ok = 0;
    foreach (array_chunk($urls, 10) as $chunk) {
        foreach ($importer->bulk($chunk, $options) as $r) {
            $r['ok'] ? $ok++ : $this->newLine() && $this->warn($r['url'].': '.$r['message']);
            $bar->advance();
        }
    }
    $bar->finish();
    $this->newLine();
    $this->info("{$ok} matéria(s) adicionada(s).");

    return 0;
})->purpose('Adiciona em massa as matérias dos links de um arquivo de texto (um por linha)');

Artisan::command('portal:atualizar {--verificar : só confere se há versão nova} {--arquivo= : pacote .zip baixado} {--sim : não pergunta}', function (UpdateService $updates): int {
    if (! $this->option('arquivo')) {
        $check = $updates->check(true);
        $this->line('Instalada: '.$check['current'].' · Publicada: '.($check['latest'] ?: '—'));
        if ($check['error']) {
            $this->warn($check['error']);
        }
        if (! $check['available']) {
            $this->info('Nada para atualizar.');

            return $check['error'] ? 1 : 0;
        }
        if ($this->option('verificar')) {
            $this->info('Nova versão disponível: '.$check['latest']);
            if ($check['notes']) {
                $this->line($check['notes']);
            }

            return 0;
        }
        $this->info('Baixando a versão '.$check['latest'].($check['source'] === 'branch' ? ' (código da branch '.$check['branch'].')' : '').'...');
        $zip = $updates->downloadLatest($check);
    } else {
        $zip = (string) $this->option('arquivo');
        if (! is_file($zip)) {
            $this->error('Arquivo não encontrado: '.$zip);

            return 1;
        }
    }
    $plan = $updates->prepare($zip);
    $this->table(['O que', 'Quantos'], [
        ['Arquivos alterados', count($plan['changed'])], ['Arquivos novos', count($plan['added'])],
        ['Arquivos removidos', count($plan['removed'])], ['Mudanças no banco', count($plan['migrations'])],
        ['Mantidos (alterados no servidor)', count($plan['kept'])],
    ]);
    if ($this->option('verificar') || (! $this->option('sim') && ! $this->confirm('Instalar a versão '.$plan['version'].' agora?'))) {
        $updates->cleanup();

        return 0;
    }
    try {
        $result = $updates->apply($plan, fn (string $m) => $this->line(' · '.$m));
    } catch (Throwable $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info("Atualizado de {$result['from']} para {$result['to']}. Para desfazer: Painel › Atualizações.");

    return 0;
})->purpose('Atualiza o sistema para a última versão publicada (só o que mudou, com backup e desfazer)');

Artisan::command('portal:verificar-atualizacao', function (UpdateService $updates): int {
    if (! setting('update.auto_check', true)) {
        return 0;
    }
    $check = $updates->check(true);
    if ($check['available'] && setting('update.notified') !== $check['latest'] && ($to = MailConfig::notifyList())) {
        try {
            MailConfig::apply();
            Mail::to($to)->send(new SimpleMail(
                subjectLine: 'Nova versão do Portal de Notícias: '.$check['latest'],
                heading: 'Versão '.$check['latest'].' disponível',
                details: ['Instalada' => $check['current'], 'Nova' => $check['latest'], 'Novidades' => Str::limit($check['notes'], 600)],
                buttonText: 'Abrir Atualizações',
                buttonUrl: route('admin.updates.index'),
            ));
            Settings::set(['update.notified' => $check['latest']]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    return 0;
})->purpose('Confere se saiu versão nova e avisa por e-mail');

// Uma linha no cron do servidor roda tudo: * * * * * php artisan schedule:run
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
Schedule::command('portal:breaking-cleanup')->everyFiveMinutes();
Schedule::command('portal:prune-stats')->weekly();
Schedule::command('queue:prune-failed --hours=168')->weekly();

// 1.1
Schedule::call(fn () => ServerMonitor::beat())->everyMinute()->name('portal-heartbeat');
Schedule::command('portal:fontes')->everyFiveMinutes()->withoutOverlapping(30);
Schedule::command('portal:backup-agendado')->hourlyAt(5)->withoutOverlapping(120);
Schedule::command('portal:monitor')->hourly();
Schedule::command('portal:verificar-atualizacao')->everySixHours();

// Atualização interrompida (limite de tempo ou memória da hospedagem) pode deixar o site preso em manutenção.
// Depois de 30 minutos parado, o agendador tira o site da manutenção sozinho.
Schedule::call(function (): void {
    $down = storage_path('framework/down');
    if (is_file($down) && filemtime($down) < time() - 1800) {
        Artisan::call('up');
    }
})->everyFiveMinutes()->evenInMaintenanceMode()->name('portal-sair-da-manutencao-presa');
