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
use App\Models\User;
use App\Services\BackupService;
use App\Support\ServerMonitor;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/** Backups: criar, agendar, baixar, enviar e restaurar (dono e super admin). */
class BackupController extends Controller
{
    public function __construct(private readonly BackupService $backups) {}

    public function index(): View
    {
        return view('admin.backups.index', [
            'backups' => BackupService::available() ? $this->backups->list() : [],
            'available' => BackupService::available(),
            'types' => BackupService::TYPES,
            'total' => BackupService::available() ? $this->backups->totalSize() : 0,
            'disk' => ServerMonitor::disk(),
            'dir' => $this->backups->directory(),
            'maxUpload' => ini_get('upload_max_filesize'),
            'cron' => ServerMonitor::lastBeat(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', 'in:'.implode(',', array_keys(BackupService::TYPES))], 'note' => ['nullable', 'string', 'max:120']]);
        try {
            $file = $this->backups->create($data['type'], ['note' => $data['note'] ?? '', 'with_key' => true]);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Não foi possível criar o backup: '.Str::limit($e->getMessage(), 200));
        }
        ActivityLog::record('backup', 'Criou o backup '.$file);

        return back()->with('success', 'Backup criado: '.$file.'. Baixe uma cópia e guarde fora do servidor.');
    }

    public function schedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'auto' => ['required', 'in:off,daily,weekly'],
            'auto_type' => ['required', 'in:completo,banco,materias'],
            'hour' => ['required', 'integer', 'between:0,23'],
            'keep' => ['required', 'integer', 'between:1,60'],
        ]);
        Settings::set([
            'backup.auto' => $data['auto'],
            'backup.auto_type' => $data['auto_type'],
            'backup.hour' => (int) $data['hour'],
            'backup.keep' => (int) $data['keep'],
            'backup.notify' => $request->boolean('notify'),
        ]);
        ActivityLog::record('settings', 'Alterou o backup automático');

        return back()->with('success', 'Backup automático salvo.');
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2097152']], [], ['file' => 'arquivo de backup']);
        $file = $request->file('file');
        if (strtolower($file->getClientOriginalExtension()) !== 'zip' || $this->backups->manifest($file->getRealPath()) === null) {
            return back()->with('error', 'Este arquivo não é um backup do Portal de Notícias (.zip gerado por esta tela).');
        }
        $name = 'enviado-'.now()->format('Y-m-d_His').'-'.Str::slug(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 40, '')).'.zip';
        $file->move($this->backups->directory(), $name);
        ActivityLog::record('backup', 'Enviou o backup '.$name);

        return back()->with('success', 'Backup enviado. Agora é só clicar em "Restaurar" na lista.');
    }

    public function download(string $file): BinaryFileResponse
    {
        try {
            $path = $this->backups->path($file);
        } catch (Throwable) {
            abort(404);
        }
        ActivityLog::record('backup', 'Baixou o backup '.basename($path));

        return response()->download($path, basename($path), ['Content-Type' => 'application/zip']);
    }

    public function restore(Request $request, string $file): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']], [], ['password' => 'sua senha']);
        if (! Hash::check((string) $request->input('password'), (string) $request->user()->password)) {
            return back()->with('error', 'Senha incorreta. A restauração não foi feita.');
        }
        try {
            $path = $this->backups->path($file);
            $email = $request->user()->email;
            $result = $this->backups->restore($path, ['use_key' => $request->boolean('use_key'), 'safety' => true]);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'A restauração falhou e nada foi alterado no banco: '.Str::limit($e->getMessage(), 220));
        }
        $summary = collect($result)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' · ');
        try {
            ActivityLog::record('backup', 'Restaurou o backup '.basename($path).' ('.$summary.')');
        } catch (Throwable) {
        }
        // depois de um backup completo a conta logada pode ter mudado
        if (in_array($result['tipo'], ['completo', 'banco'], true) && ! User::where('email', $email)->exists()) {
            auth()->logout();

            return redirect()->route('login')->with('success', 'Backup restaurado. Entre com uma conta que existia no backup.');
        }

        return back()->with('success', 'Backup restaurado. '.$summary);
    }

    public function destroy(string $file): RedirectResponse
    {
        try {
            $this->backups->delete($file);
        } catch (Throwable) {
            abort(404);
        }
        ActivityLog::record('backup', 'Apagou o backup '.basename($file));

        return back()->with('success', 'Backup apagado.');
    }
}
