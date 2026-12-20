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
use App\Models\ActivityLog;
use App\Models\Ad;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Support\ServerMonitor as M;
use App\Support\Settings;
use App\Support\SslCertificate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Monitoramento do servidor (super admin): disco, memória, processador, banco, cron e alertas. */
class MonitorController extends Controller
{
    public function index(): View
    {
        Cache::forget('monitor.alert_count');
        $history = Schema::hasTable('server_metrics')
            ? DB::table('server_metrics')->where('created_at', '>=', now()->subDays(7))->orderBy('created_at')->get()
            : collect();

        return view('admin.monitor.index', [
            'env' => M::environment(),
            'disk' => M::disk(),
            'mem' => M::memory(),
            'cpu' => M::cpu(),
            'usage' => M::usage(),
            'checks' => M::checks(),
            'alerts' => M::alerts(),
            'logErrors' => M::recentErrors(),
            'ssl' => SslCertificate::info(request()->boolean('ssl')),
            'sslLog' => SslCertificate::log(),
            'sslVps' => SslCertificate::vpsRenewal(),
            'beat' => M::lastBeat(),
            'dbOk' => M::databaseOk(),
            'php' => [
                'Versão' => PHP_VERSION,
                'Memória (memory_limit)' => ini_get('memory_limit'),
                'Tempo máximo (max_execution_time)' => ini_get('max_execution_time').' s',
                'Envio de arquivo (upload_max_filesize)' => ini_get('upload_max_filesize'),
                'Envio de formulário (post_max_size)' => ini_get('post_max_size'),
                'Memória usada agora' => M::bytes(memory_get_usage(true)),
                'Laravel' => app()->version(),
                'Portal de Notícias' => config('portal.version'),
                'Banco' => DB::connection()->getDriverName(),
                'Cache / fila' => config('cache.default').' / '.config('queue.default'),
            ],
            'counts' => [
                'Matérias' => Post::count(),
                'Imagens' => Media::count(),
                'Usuários' => User::count(),
                'Anúncios' => Ad::count(),
                'Tarefas na fila' => DB::table('jobs')->count(),
                'Tarefas com falha' => DB::table('failed_jobs')->count(),
            ],
            'series' => [
                'Disco usado (%)' => $this->spark($history->pluck('disk_pct')->all(), 100),
                'Memória usada (%)' => $this->spark($history->pluck('ram_pct')->all(), 100),
                'Carga do processador' => $this->spark($history->pluck('load1')->all()),
                'Banco de dados' => $this->spark($history->pluck('db_bytes')->all(), null, true),
            ],
            'historyFrom' => $history->first()?->created_at,
        ]);
    }

    /** Números ao vivo para a tela se atualizar sozinha. */
    public function live(): JsonResponse
    {
        $disk = M::disk();
        $mem = M::memory();
        $cpu = M::cpu();

        return response()->json([
            'disk_pct' => $disk['pct'],
            'disk_free' => M::bytes($disk['free']),
            'ram_pct' => $mem['pct'],
            'ram_free' => M::bytes($mem['available']),
            'cpu_pct' => $cpu['pct'],
            'load' => $cpu['load'] ? implode(' · ', array_map(fn ($l) => number_format($l, 2, ',', ''), $cpu['load'])) : 'não informado',
            'php_mem' => M::bytes(memory_get_usage(true)),
            'time' => now()->format('H:i:s'),
        ]);
    }

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate(['disk_alert' => ['required', 'integer', 'between:50,99'], 'alert_to' => ['nullable', 'string', 'max:300']]);
        Settings::set([
            'monitor.disk_alert' => (int) $data['disk_alert'],
            'monitor.email' => $request->boolean('email'),
            'monitor.alert_to' => $data['alert_to'] ?? '',
        ]);
        Cache::forget('monitor.alert_count');
        ActivityLog::record('settings', 'Alterou os alertas do monitoramento');

        return back()->with('success', 'Alertas salvos.');
    }

    /** "Renovar agora": deixa o pedido para o cron da VPS (root), que renova em até 5 minutos. */
    public function renewSsl(): RedirectResponse
    {
        if (! SslCertificate::vpsRenewal()) {
            return back()->with('error', SslCertificate::renewal()['renewal']);
        }
        $last = setting('ssl.last_request');
        if ($last && Carbon::parse($last)->gt(now()->subDay())) {
            // a Let's Encrypt limita renovações repetidas do mesmo certificado
            return back()->with('error', 'Já houve um pedido de renovação nas últimas 24 horas. A renovação automática continua ligada.');
        }
        SslCertificate::requestRenewal();
        ActivityLog::record('system', 'Pediu a renovação do certificado https');

        return back()->with('success', 'Pedido enviado: o certificado será renovado em até 5 minutos. Depois clique em "Conferir de novo".');
    }

    public function clearLog(): RedirectResponse
    {
        $file = storage_path('logs/laravel.log');
        if (is_file($file)) {
            file_put_contents($file, '');
        }
        ActivityLog::record('system', 'Limpou o registro de erros');

        return back()->with('success', 'Registro de erros limpo.');
    }

    /**
     * Pontos de um gráfico de linha simples (SVG 300x60).
     *
     * @param  list<float|int|null>  $values
     * @return array{points: string, last: string, min: string, max: string}|null
     */
    private function spark(array $values, ?float $max = null, bool $bytes = false): ?array
    {
        $values = array_values(array_filter($values, fn ($v) => $v !== null));
        if (count($values) < 2) {
            return null;
        }
        $hi = $max ?? max($values);
        $lo = $max !== null ? 0 : min($values);
        $range = ($hi - $lo) ?: 1;
        $n = count($values) - 1;
        $pts = [];
        foreach ($values as $i => $v) {
            $pts[] = round($i / $n * 300, 1).','.round(58 - (($v - $lo) / $range) * 54, 1);
        }
        $fmt = fn ($v) => $bytes ? M::bytes((int) $v) : number_format((float) $v, 1, ',', '.');

        return ['points' => implode(' ', $pts), 'last' => $fmt(end($values)), 'min' => $fmt(min($values)), 'max' => $fmt(max($values))];
    }
}
