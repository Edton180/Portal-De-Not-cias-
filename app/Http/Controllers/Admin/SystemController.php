<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ServerMonitor;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** Sistema (só super admin): versões, servidor, fila e limpeza de cache. */
class SystemController extends Controller
{
    public function index(): View
    {
        $disk = function_exists('disk_free_space') ? @disk_free_space(base_path()) : false;

        return view('admin.system.index', [
            'info' => [
                'Portal de Notícias' => config('portal.version'),
                'Laravel' => app()->version(),
                'PHP' => PHP_VERSION,
                'Banco de dados' => DB::connection()->getDriverName().' '.(DB::connection()->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION) ?? ''),
                'Servidor web' => (string) ($_SERVER['SERVER_SOFTWARE'] ?? 'linha de comando'),
                'Limite de envio (upload_max_filesize)' => ini_get('upload_max_filesize'),
                'Memória do PHP' => ini_get('memory_limit'),
                'Espaço livre em disco' => $disk ? number_format($disk / 1024 / 1024 / 1024, 1, ',', '.').' GB' : 'não informado',
                'Fila (QUEUE_CONNECTION)' => config('queue.default'),
                'E-mail (MAIL_MAILER)' => config('mail.default'),
                'Fuso horário' => config('app.timezone'),
                'Endereço (APP_URL)' => config('app.url'),
            ],
            'envio' => $this->uploadCheck(),
            'cron' => $this->cronLine(),
            'temp' => $this->tempSize(),
            'jobs' => DB::table('jobs')->count(),
            'failed' => DB::table('failed_jobs')->count(),
        ]);
    }

    /** Limpa só o que o sistema recria sozinho (caches). Nunca toca em matérias, fotos, banco ou envios. */
    public function clearCache(): RedirectResponse
    {
        foreach (['cache:clear', 'config:clear', 'route:clear', 'view:clear', 'event:clear'] as $cmd) {
            Artisan::call($cmd);
        }
        Settings::flush();

        return back()->with('success', 'Caches limpos. Matérias, fotos, banco de dados e configurações continuam intactos.');
    }

    /** Apaga arquivos temporários velhos: envios de backup incompletos (+24h), logs (+14 dias) e views compiladas. */
    public function clearTemp(): RedirectResponse
    {
        $n = 0;
        $limite24 = now()->subDay()->getTimestamp();
        $envios = storage_path('app/importacoes/envios');
        foreach (File::isDirectory($envios) ? File::directories($envios) : [] as $dir) {
            if (@filemtime($dir) < $limite24 && ! File::exists($dir.'/pronto')) {
                $n += count(File::allFiles($dir));
                File::deleteDirectory($dir);
            }
        }
        $limite14 = now()->subDays(14)->getTimestamp();
        foreach (File::glob(storage_path('logs/laravel-*.log')) ?: [] as $log) {
            if (@filemtime($log) < $limite14 && @unlink($log)) {
                $n++;
            }
        }
        foreach (File::glob(storage_path('framework/views/*.php')) ?: [] as $v) {
            if (@unlink($v)) {
                $n++;
            }
        }

        return back()->with('success', $n.' arquivo(s) temporário(s) removido(s). Nada do conteúdo do site foi tocado.');
    }

    /** @return array{linha: string, nota: ?string} */
    private function cronLine(): array
    {
        if (str_contains(ServerMonitor::environment()['type'], 'hPanel')) {
            // o hPanel não aceita ">>", "&&" nem "2>&1" no campo do comando, e o php do cron pode ser outro: caminho completo do PHP 8.3
            return [
                'linha' => '/opt/alt/php83/usr/bin/php '.base_path('artisan').' schedule:run',
                'nota' => 'Na Hostinger: hPanel › Avançado › Cron Jobs › Personalizado, "a cada minuto". Cole só este comando, sem ">>" nem "2>&1" (o hPanel não aceita esses símbolos). Se o PHP 8.3 estiver em outro caminho, rode "ls /opt/alt" no SSH.',
            ];
        }

        return ['linha' => '* * * * * cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1', 'nota' => null];
    }

    private function disabledFunctions(): string
    {
        $off = array_filter(['proc_open', 'exec', 'shell_exec', 'symlink', 'popen', 'set_time_limit', 'ini_set', 'disk_free_space'], fn (string $f): bool => ! function_exists($f));

        return $off === [] ? 'nenhuma das que o portal usa' : implode(', ', $off).' (sem problema: o portal confere antes de usar e segue sem elas)';
    }

    private function tempSize(): string
    {
        $bytes = 0;
        foreach ([storage_path('app/importacoes/envios'), storage_path('framework/views')] as $dir) {
            foreach (File::isDirectory($dir) ? File::allFiles($dir) : [] as $f) {
                $bytes += $f->getSize();
            }
        }

        return number_format($bytes / 1024 / 1024, 1, ',', '.').' MB';
    }

    /** @return array{linhas: list<array{0: string, 1: string, 2: bool}>, ok: bool} */
    private function uploadCheck(): array
    {
        $bytes = static function (string $v): int {
            $v = trim($v);
            $n = (float) $v;

            return (int) match (strtolower(substr($v, -1))) {
                'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n,
            };
        };
        $upload = $bytes((string) ini_get('upload_max_filesize'));
        $post = $bytes((string) ini_get('post_max_size'));
        $limite = min($upload ?: PHP_INT_MAX, $post ?: PHP_INT_MAX);
        $parte = (int) max(262144, min(4194304, $limite * 0.8));
        $pasta = storage_path('app/importacoes');
        @File::ensureDirectoryExists($pasta);
        $livre = function_exists('disk_free_space') ? @disk_free_space($pasta) : false;
        $linhas = [
            ['Gravação em storage/app/importacoes', is_writable($pasta) ? 'sim' : 'NÃO — ajuste as permissões da pasta storage', is_writable($pasta)],
            ['Extensão ZipArchive (ler .zip)', class_exists(\ZipArchive::class) ? 'sim' : 'NÃO — peça ao suporte para ativar a extensão zip do PHP', class_exists(\ZipArchive::class)],
            ['Tamanho de cada parte do envio', number_format($parte / 1024, 0, ',', '.').' KB (o envio é feito em partes: não importa o tamanho do arquivo)', $parte >= 262144],
            ['Espaço livre para o envio', $livre ? number_format($livre / 1073741824, 1, ',', '.').' GB' : 'não informado', ! $livre || $livre > 268435456],
            ['Tempo máximo do PHP (max_execution_time)', ((int) ini_get('max_execution_time') === 0 ? 'sem limite' : ini_get('max_execution_time').' s').' — a importação continua de onde parou', true],
            ['Funções do PHP desativadas pela hospedagem', $this->disabledFunctions(), true],
            ['Restrição de pastas (open_basedir)', ini_get('open_basedir') ? 'ativa — normal em hospedagem compartilhada, o sistema só usa a própria pasta' : 'desativada', true],
        ];

        return ['linhas' => $linhas, 'ok' => collect($linhas)->every(fn ($l) => $l[2])];
    }

    public function optimize(): RedirectResponse
    {
        Artisan::call('optimize');

        return back()->with('success', 'Configurações e rotas guardadas em cache (o site fica mais rápido).');
    }
}
