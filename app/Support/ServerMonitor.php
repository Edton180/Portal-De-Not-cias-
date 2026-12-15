<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use App\Services\BackupService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Lê a saúde do servidor onde o portal está instalado — VPS, hospedagem cPanel, Windows ou o
 * computador local — usando só o que o PHP consegue ver, sem programas extras.
 * Em hospedagem compartilhada algumas leituras (memória, processador) podem vir vazias: o painel
 * mostra "não informado pela hospedagem" em vez de errar.
 */
final class ServerMonitor
{
    public const REQUIRED_EXT = ['pdo', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'gd', 'curl', 'dom', 'zip'];

    public const OPTIONAL_EXT = ['intl', 'bcmath', 'exif', 'opcache', 'redis', 'imagick'];

    public static function heartbeatFile(): string
    {
        return storage_path('app/private/heartbeat.txt');
    }

    /** Chamado pelo agendador a cada minuto: prova de que o cron está funcionando. */
    public static function beat(): void
    {
        @mkdir(dirname(self::heartbeatFile()), 0750, true);
        @file_put_contents(self::heartbeatFile(), (string) time());
    }

    public static function lastBeat(): ?Carbon
    {
        $t = @file_get_contents(self::heartbeatFile());

        return $t ? Carbon::createFromTimestamp((int) $t)->timezone(config('app.timezone')) : null;
    }

    public static function environment(): array
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local');
        $cpanel = @is_dir('/usr/local/cpanel')
            || (preg_match('#^(/home\d*/[^/]+)/#', base_path(), $mm) === 1 && @is_dir($mm[1].'/public_html'));
        $docker = is_file('/.dockerenv');
        $hostinger = preg_match('#^/home\d*/u\d+/domains/#', str_replace('\\', '/', base_path())) === 1;

        $type = match (true) {
            $local => 'Computador local (localhost)',
            PHP_OS_FAMILY === 'Windows' => 'Servidor Windows',
            $hostinger => 'Hospedagem Hostinger (hPanel)',
            $cpanel => 'Hospedagem compartilhada (cPanel)',
            $docker => 'Contêiner Docker',
            default => 'Servidor VPS / dedicado',
        };

        return [
            'type' => $type,
            'os' => function_exists('php_uname') ? php_uname('s').' '.php_uname('r') : PHP_OS_FAMILY,
            'hostname' => (string) gethostname(),
            'web' => (string) ($_SERVER['SERVER_SOFTWARE'] ?? 'linha de comando'),
            'php_sapi' => PHP_SAPI,
        ];
    }

    /** @return array{total: ?int, free: ?int, used: ?int, pct: ?float} */
    public static function disk(): array
    {
        $total = function_exists('disk_total_space') ? @disk_total_space(base_path()) : false;
        $free = function_exists('disk_free_space') ? @disk_free_space(base_path()) : false;
        if (! $total || $free === false) {
            return ['total' => null, 'free' => null, 'used' => null, 'pct' => null];
        }

        return ['total' => (int) $total, 'free' => (int) $free, 'used' => (int) ($total - $free), 'pct' => round(($total - $free) / $total * 100, 1)];
    }

    /** @return array{total: ?int, available: ?int, pct: ?float} */
    public static function memory(): array
    {
        $info = @file_get_contents('/proc/meminfo');
        if ($info && preg_match('/MemTotal:\s+(\d+)/', $info, $t) && preg_match('/MemAvailable:\s+(\d+)/', $info, $a)) {
            $total = (int) $t[1] * 1024;
            $avail = (int) $a[1] * 1024;

            return ['total' => $total, 'available' => $avail, 'pct' => round(($total - $avail) / $total * 100, 1)];
        }

        return ['total' => null, 'available' => null, 'pct' => null];
    }

    /** @return array{load: ?array<int, float>, cores: ?int, pct: ?float, uptime: ?int} */
    public static function cpu(): array
    {
        $load = function_exists('sys_getloadavg') ? @sys_getloadavg() : false;
        $cores = null;
        $cpuinfo = @file_get_contents('/proc/cpuinfo');
        if ($cpuinfo) {
            $cores = max(1, substr_count($cpuinfo, "\nprocessor") + (str_starts_with($cpuinfo, 'processor') ? 1 : 0));
        }
        $uptime = @file_get_contents('/proc/uptime');

        return [
            'load' => $load ?: null,
            'cores' => $cores,
            'pct' => $load && $cores ? round(min(100, $load[0] / $cores * 100), 1) : null,
            'uptime' => $uptime ? (int) explode(' ', $uptime)[0] : null,
        ];
    }

    /** Tamanho ocupado pelo portal: banco, imagens, backups e registros. @return array<string, ?int> */
    public static function usage(): array
    {
        return [
            'Banco de dados' => self::databaseSize(),
            'Imagens enviadas' => self::dirSize(public_path('uploads')),
            'Backups' => self::dirSize(storage_path('app/private/backups')),
            'Registros (logs)' => self::dirSize(storage_path('logs')),
            'Cache e sessões' => self::dirSize(storage_path('framework')),
        ];
    }

    public static function databaseSize(): ?int
    {
        try {
            $c = DB::connection();

            return match ($c->getDriverName()) {
                'sqlite' => is_file((string) $c->getDatabaseName()) ? (int) filesize((string) $c->getDatabaseName()) : null,
                'mysql', 'mariadb' => (int) DB::selectOne('SELECT COALESCE(SUM(data_length + index_length),0) AS s FROM information_schema.tables WHERE table_schema = ?', [$c->getDatabaseName()])->s,
                'pgsql' => (int) DB::selectOne('SELECT pg_database_size(current_database()) AS s')->s,
                default => null,
            };
        } catch (Throwable) {
            return null;
        }
    }

    /** Soma o tamanho de uma pasta (com limite de tempo para pastas enormes). */
    public static function dirSize(string $dir): ?int
    {
        if (! is_dir($dir)) {
            return 0;
        }
        $total = 0;
        $start = microtime(true);
        try {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile()) {
                    $total += $f->getSize();
                }
                if (microtime(true) - $start > 4) {
                    break;
                }
            }
        } catch (Throwable) {
            return null;
        }

        return $total;
    }

    /** @return list<array{name: string, ok: bool, value: string, hint?: string}> */
    public static function checks(): array
    {
        $out = [];
        $out[] = ['name' => 'Versão do PHP', 'ok' => version_compare(PHP_VERSION, '8.3.0', '>='), 'value' => PHP_VERSION, 'hint' => 'Use PHP 8.3 ou mais novo.'];
        foreach (self::REQUIRED_EXT as $ext) {
            $out[] = ['name' => 'Extensão '.$ext, 'ok' => extension_loaded($ext), 'value' => extension_loaded($ext) ? 'ativa' : 'faltando', 'hint' => 'Ative no painel da hospedagem (Selecionar versão do PHP › Extensões) ou instale o pacote php-'.$ext.'.'];
        }
        foreach ([storage_path(), base_path('bootstrap/cache'), public_path('uploads')] as $dir) {
            $ok = is_dir($dir) ? is_writable($dir) : @mkdir($dir, 0755, true);
            $out[] = ['name' => 'Gravação em '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $dir), 'ok' => (bool) $ok, 'value' => $ok ? 'ok' : 'sem permissão', 'hint' => 'Dê permissão de escrita (755 ou 775) a esta pasta.'];
        }
        $beat = self::lastBeat();
        $cronOk = $beat !== null && $beat->gt(now()->subMinutes(5));
        $out[] = ['name' => 'Tarefas agendadas (cron)', 'ok' => $cronOk, 'value' => $beat ? 'última execução '.$beat->diffForHumans() : 'nunca executou', 'hint' => 'Cadastre o cron do servidor (linha abaixo). Sem ele não há backup automático, importação automática nem envio da newsletter.'];
        $out[] = ['name' => 'Modo de depuração (APP_DEBUG)', 'ok' => ! config('app.debug') || app()->environment('local'), 'value' => config('app.debug') ? 'ligado' : 'desligado', 'hint' => 'Em produção deixe APP_DEBUG=false no .env: ligado, mostra detalhes internos em caso de erro.'];
        $https = str_starts_with((string) config('app.url'), 'https://');
        $out[] = ['name' => 'Endereço seguro (HTTPS)', 'ok' => $https || app()->environment('local'), 'value' => $https ? 'sim' : 'não', 'hint' => 'Instale o certificado SSL (Let\'s Encrypt / AutoSSL) e use https:// no APP_URL.'];
        $last = setting('backup.last_at');
        $backupOk = $last && Carbon::parse($last)->gt(now()->subDays(8));
        $out[] = ['name' => 'Backup recente', 'ok' => (bool) $backupOk, 'value' => $last ? Carbon::parse($last)->timezone(config('app.timezone'))->format('d/m/Y H:i') : 'nenhum', 'hint' => 'Ligue o backup automático em Backups ou faça um agora.'];
        $disk = self::disk();
        $limit = (int) setting('monitor.disk_alert', 90);
        $out[] = ['name' => 'Espaço em disco', 'ok' => $disk['pct'] === null || $disk['pct'] < $limit, 'value' => $disk['pct'] !== null ? $disk['pct'].'% usado' : 'não informado', 'hint' => 'Apague backups antigos, registros (logs) ou aumente o plano.'];
        $ssl = SslCertificate::info();
        if ($ssl['host'] !== null) {
            $sslOk = $ssl['ok'] && $ssl['valid'] && $ssl['days'] !== null && $ssl['days'] >= 14;
            $out[] = ['name' => 'Certificado de segurança (https)', 'ok' => $sslOk,
                'value' => $ssl['ok'] && $ssl['expires_at'] ? ($ssl['days'] < 0 ? 'VENCIDO em '.$ssl['expires_at']->format('d/m/Y') : ($ssl['valid'] ? 'válido' : 'não confiável').' até '.$ssl['expires_at']->format('d/m/Y').' ('.$ssl['days'].' dias)') : ($ssl['error'] ?? 'sem https'),
                'hint' => $ssl['error'] && $ssl['ok'] ? $ssl['error'].' '.$ssl['renewal'] : $ssl['renewal']];
            $out[] = ['name' => 'Renovação automática do certificado', 'ok' => $ssl['auto'], 'value' => $ssl['auto'] ? 'ligada' : 'não encontrada', 'hint' => $ssl['renewal']];
        }
        $out[] = ['name' => 'OPcache (velocidade do PHP)', 'ok' => function_exists('opcache_get_status') && (bool) (@opcache_get_status(false)['opcache_enabled'] ?? false), 'value' => function_exists('opcache_get_status') && (@opcache_get_status(false)['opcache_enabled'] ?? false) ? 'ativo' : 'inativo', 'hint' => 'Opcional, mas deixa o site bem mais rápido.', 'optional' => true];

        return $out;
    }

    /** Avisos importantes (o que está com problema), para o painel e para o e-mail. @return list<string> */
    public static function alerts(): array
    {
        return array_values(array_map(fn ($c) => $c['name'].': '.$c['value'].' — '.($c['hint'] ?? ''), array_filter(self::checks(), fn ($c) => ! $c['ok'] && empty($c['optional']))));
    }

    /** Últimos erros do registro do Laravel. @return list<string> */
    public static function recentErrors(int $limit = 15): array
    {
        $file = storage_path('logs/laravel.log');
        if (! is_file($file)) {
            return [];
        }
        $size = filesize($file);
        $fh = fopen($file, 'r');
        fseek($fh, max(0, $size - 400000));
        $chunk = (string) stream_get_contents($fh);
        fclose($fh);
        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T][\d:]+)[^\]]*\]\s+\w+\.(ERROR|CRITICAL|ALERT|EMERGENCY):\s*(.{0,300})/m', $chunk, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => $x[1].' · '.trim($x[3]), array_slice(array_reverse($m), 0, $limit));
    }

    /** Fotografia para o histórico (gravada de hora em hora). @return array<string, mixed> */
    public static function snapshot(): array
    {
        $disk = self::disk();
        $mem = self::memory();
        $cpu = self::cpu();

        return [
            'disk_pct' => $disk['pct'],
            'disk_free' => $disk['free'],
            'ram_pct' => $mem['pct'],
            'load1' => $cpu['load'][0] ?? null,
            'db_bytes' => self::databaseSize(),
            'uploads_bytes' => self::dirSize(public_path('uploads')),
            'created_at' => now(),
        ];
    }

    public static function bytes(?int $b): string
    {
        if ($b === null) {
            return 'não informado';
        }
        $u = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $v = (float) $b;
        while ($v >= 1024 && $i < count($u) - 1) {
            $v /= 1024;
            $i++;
        }

        return number_format($v, $i >= 2 ? 1 : 0, ',', '.').' '.$u[$i];
    }

    public static function duration(?int $seconds): string
    {
        if ($seconds === null) {
            return 'não informado';
        }
        $d = intdiv($seconds, 86400);
        $h = intdiv($seconds % 86400, 3600);

        return ($d ? $d.' dia(s) e ' : '').$h.' hora(s)';
    }

    /** Usado pelo e-mail diário e pela tela: DB de pé? */
    public static function databaseOk(): bool
    {
        try {
            DB::select('SELECT 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function lastBackup(): ?array
    {
        return (new BackupService)->list()[0] ?? null;
    }
}
