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
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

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
            'jobs' => DB::table('jobs')->count(),
            'failed' => DB::table('failed_jobs')->count(),
        ]);
    }

    public function clearCache(): RedirectResponse
    {
        Artisan::call('optimize:clear');
        Settings::flush();

        return back()->with('success', 'Caches limpos.');
    }

    public function optimize(): RedirectResponse
    {
        Artisan::call('optimize');

        return back()->with('success', 'Configurações e rotas guardadas em cache (o site fica mais rápido).');
    }
}
