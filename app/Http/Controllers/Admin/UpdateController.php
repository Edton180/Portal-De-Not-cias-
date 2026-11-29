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
use App\Services\UpdateService;
use App\Support\ServerMonitor;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/** Atualizações do sistema (super admin): conferir, ver o que muda, atualizar e desfazer. */
class UpdateController extends Controller
{
    public function __construct(private readonly UpdateService $updates) {}

    public function index(Request $request): View
    {
        $check = $this->updates->check($request->boolean('verificar'));

        return view('admin.updates.index', [
            'check' => $check,
            'plan' => session('update_plan'),
            'log' => session('update_log', []),
            'history' => $this->updates->historyList(),
            'rollbacks' => $this->updates->rollbacks(),
            'repo' => $this->updates->repository(),
            'hasToken' => (string) setting('update.token', '') !== '' || (bool) config('portal.update_token'),
            'disk' => ServerMonitor::disk(),
            'zip' => class_exists(\ZipArchive::class),
            'writable' => is_writable(base_path('app')) && is_writable(base_path('vendor')) && is_writable(base_path('resources')),
            'maxUpload' => ini_get('upload_max_filesize'),
        ]);
    }

    public function settings(Request $request): RedirectResponse
    {
        // aceita também o endereço completo: https://github.com/dono/repositorio(.git)
        $request->merge(['repo' => trim((string) preg_replace(['#^https?://(www\.)?github\.com/#i', '#\.git$#', '#/+$#'], '', trim((string) $request->input('repo'))))]);
        $data = $request->validate([
            'repo' => ['nullable', 'string', 'max:150', 'regex:#^[A-Za-z0-9_.\-]+/[A-Za-z0-9_.\-]+$#'],
            'channel' => ['required', 'in:auto,release,branch'],
            'branch' => ['nullable', 'string', 'max:100', 'regex:#^[A-Za-z0-9_.\-/]+$#'],
            'token' => ['nullable', 'string', 'max:255'],
        ], ['repo.regex' => 'Use o formato dono/repositório, ex.: Edton180/Portal-De-Not-cias-']);
        $values = ['update.repo' => $data['repo'] ?? '', 'update.channel' => $data['channel'], 'update.branch' => $data['branch'] ?? '', 'update.auto_check' => $request->boolean('auto_check')];
        if ($request->boolean('remove_token')) {
            $values['update.token'] = '';
        } elseif (! empty($data['token'])) {
            $values['update.token'] = encrypt(trim($data['token']));
        }
        Settings::set($values);
        ActivityLog::record('settings', 'Alterou as configurações de atualização');

        return redirect()->route('admin.updates.index', ['verificar' => 1])->with('success', 'Configurações de atualização salvas.');
    }

    /** Baixa a nova versão e mostra o que vai mudar, antes de aplicar. */
    public function prepare(): RedirectResponse
    {
        $check = $this->updates->check(true);
        if (! $check['available']) {
            return back()->with('error', $check['error'] ?: 'Você já está na versão mais recente.');
        }
        try {
            $this->updates->cleanup();
            $zip = $this->updates->downloadLatest($check);
            $plan = $this->updates->prepare($zip);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Não foi possível preparar a atualização: '.Str::limit($e->getMessage(), 300));
        }

        return back()->with('update_plan', $this->summary($plan))->with('success', 'Versão '.$plan['version'].' baixada e conferida. Veja abaixo o que muda e confirme.');
    }

    /** Pacote enviado do computador (sem acesso ao GitHub, ou versão específica). */
    public function upload(Request $request): RedirectResponse
    {
        $request->validate(['package' => ['required', 'file', 'extensions:zip', 'max:512000']], [], ['package' => 'pacote']);
        try {
            $this->updates->cleanup();
            $path = $this->updates->directory().'/portal-enviado-'.now()->format('YmdHis').'.zip';
            $request->file('package')->move(dirname($path), basename($path));
            $plan = $this->updates->prepare($path);
        } catch (Throwable $e) {
            return back()->with('error', Str::limit($e->getMessage(), 300));
        }
        if (version_compare($plan['version'], $this->updates->currentVersion(), '<')) {
            $plan['downgrade'] = true;
        }

        return back()->with('update_plan', $this->summary($plan))->with('success', 'Pacote da versão '.$plan['version'].' conferido. Veja abaixo o que muda e confirme.');
    }

    public function apply(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string'], 'dir' => ['required', 'string']]);
        if (! Hash::check((string) $request->input('password'), (string) $request->user()->password)) {
            return back()->with('error', 'Senha incorreta. Nada foi alterado.');
        }
        $dir = (string) $request->input('dir');
        if (! str_starts_with(realpath($dir) ?: '', realpath($this->updates->directory()) ?: '/nada') || ! is_file($dir.'/artisan')) {
            return back()->with('error', 'O pacote preparado não foi encontrado. Clique em "Baixar e conferir" de novo.');
        }
        $log = [];
        try {
            // refaz o plano a partir da pasta já aberta, para valer o estado atual dos arquivos
            $plan = $this->updates->planFromDirectory($dir);
            $result = $this->updates->apply($plan, function (string $m) use (&$log) {
                $log[] = now()->format('H:i:s').' '.$m;
            });
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('admin.updates.index')->with('error', Str::limit($e->getMessage(), 500))->with('update_log', $log);
        }
        ActivityLog::record('system', "Atualizou o sistema de {$result['from']} para {$result['to']}");

        return redirect()->route('admin.updates.index')
            ->with('success', "Sistema atualizado para a versão {$result['to']}: {$result['changed']} arquivo(s) alterado(s), {$result['added']} novo(s), {$result['removed']} removido(s), {$result['migrations']} migração(ões) do banco. Nenhum dado foi alterado.")
            ->with('update_log', $log);
    }

    public function undo(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string'], 'file' => ['required', 'string']]);
        if (! Hash::check((string) $request->input('password'), (string) $request->user()->password)) {
            return back()->with('error', 'Senha incorreta. Nada foi alterado.');
        }
        try {
            $meta = $this->updates->undo((string) $request->input('file'));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Não foi possível desfazer: '.Str::limit($e->getMessage(), 300));
        }
        ActivityLog::record('system', 'Desfez a atualização para a versão '.($meta['to'] ?? '?'));

        return redirect()->route('admin.updates.index')->with('success', 'Atualização desfeita: o sistema voltou para a versão '.($meta['from'] ?? 'anterior').'.');
    }

    /** Plano resumido para a tela (as listas grandes ficam só com os primeiros itens). @param array<string, mixed> $plan */
    private function summary(array $plan): array
    {
        $out = $plan;
        unset($out['files']);
        foreach (['changed', 'added', 'removed', 'kept', 'migrations'] as $k) {
            $out['count_'.$k] = count($plan[$k]);
            $out[$k] = array_slice($plan[$k], 0, 300);
        }
        // pastas que mais mudam, para o resumo
        $groups = [];
        foreach (array_merge($plan['changed'], $plan['added']) as $path) {
            $top = str_starts_with($path, 'vendor/') ? 'Bibliotecas (vendor)' : (explode('/', $path)[0] ?: $path);
            $groups[$top] = ($groups[$top] ?? 0) + 1;
        }
        arsort($groups);
        $out['groups'] = $groups;

        return $out;
    }
}
