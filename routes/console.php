<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Services\Importer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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

// Uma linha no cron do servidor roda tudo: * * * * * php artisan schedule:run
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
Schedule::command('portal:breaking-cleanup')->everyFiveMinutes();
Schedule::command('portal:prune-stats')->weekly();
Schedule::command('queue:prune-failed --hours=168')->weekly();
