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
use App\Models\Category;
use App\Models\User;
use App\Services\Importer;
use App\Services\Legado\SqlImportJob;
use App\Services\MediaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/** Importar matérias antigas (migração de outro site), mantendo as datas originais. */
class ImportController extends Controller
{
    public function index(): View
    {
        $jobs = collect(glob(SqlImportJob::dir().'/*/job.json') ?: [])->map(fn ($f) => SqlImportJob::find(basename(dirname($f))))->filter()->sortByDesc('id')->take(10);

        return view('admin.import.index', [
            'jobs' => $jobs,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'maxUpload' => ini_get('upload_max_filesize'),
        ]);
    }

    public function store(Request $request, Importer $importer): RedirectResponse
    {
        sem_limite_de_tempo(0);
        aumentar_memoria('1024M');
        $data = $request->validate([
            'source' => ['required', 'in:wordpress,csv,rss'],
            'file' => ['nullable', 'required_unless:source,rss', 'file', 'max:204800'],
            'rss_url' => ['nullable', 'required_if:source,rss', 'url'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:published,draft'],
        ], [], ['file' => 'arquivo', 'rss_url' => 'endereço do feed']);

        $importer->options([
            'category_id' => $data['category_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'download_images' => $request->boolean('download_images'),
            'update_existing' => $request->boolean('update_existing'),
            'show_updated' => $request->boolean('show_updated'),
            'status' => $data['status'],
            'create_authors' => $data['source'] === 'wordpress',
        ]);

        $report = match ($data['source']) {
            'wordpress' => $importer->wordpress($request->file('file')->getRealPath()),
            'csv' => $importer->csv($request->file('file')->getRealPath()),
            'rss' => $importer->rss($data['rss_url']),
        };
        ActivityLog::record('import', "Importou matérias ({$data['source']}): {$report['created']} novas, {$report['updated']} atualizadas, {$report['skipped']} puladas");

        $explain = $report['skipped'] ? ' Puladas = matérias que já estavam no portal (mesmo endereço ou mesmo nome de arquivo) ou sem título. Marque "Atualizar as que já existem" para sobrescrevê-las.' : '';

        return back()->with('success', "Importação concluída: {$report['created']} matéria(s) nova(s), {$report['updated']} atualizada(s), {$report['skipped']} pulada(s), {$report['images']} imagem(ns) baixada(s).".$explain)
            ->with('import_errors', array_slice($report['errors'], 0, 50));
    }

    // ---------------------------------------------------------------- backup .sql do site antigo

    /** Recebe o backup .sql (WordPress ou sistema antigo (PHP próprio)) e mostra o que vai entrar. */
    public function sqlUpload(Request $request): RedirectResponse
    {
        sem_limite_de_tempo(0);
        aumentar_memoria('1024M');
        $super = $request->user()->hasPermission('system.manage');
        $data = $request->validate([
            'sql_file' => ['nullable', 'required_without:sql_path', 'file', 'max:512000'],
            'sql_path' => ['nullable', $super ? 'string' : 'prohibited', 'max:500'],
            'old_folder' => ['nullable', $super ? 'string' : 'prohibited', 'max:500'],
            'old_url' => ['nullable', 'url', 'max:300'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:published,draft'],
        ], [], ['sql_file' => 'arquivo do backup', 'sql_path' => 'caminho do arquivo no servidor', 'old_folder' => 'pasta do site antigo', 'old_url' => 'endereço do site antigo']);

        if (! empty($data['sql_path'])) {
            $path = (string) $data['sql_path'];
            if (! is_file($path) || ! preg_match('/\.(sql|zip|gz)$/i', $path)) {
                return back()->withInput()->withErrors(['sql_path' => 'Arquivo não encontrado no servidor (precisa terminar em .sql, .zip ou .gz).']);
            }
            $source = $path;
            $name = basename($path);
        } else {
            $file = $request->file('sql_file');
            $name = (string) $file->getClientOriginalName();
            if (! preg_match('/\.(sql|zip|gz)$/i', $name)) {
                return back()->withInput()->withErrors(['sql_file' => 'Envie o backup do banco: arquivo .sql, ou compactado em .zip ou .gz.']);
            }
            $source = (string) $file->getRealPath();
        }
        $folder = trim((string) ($data['old_folder'] ?? ''));
        if ($folder !== '' && ! is_dir($folder) && ! (is_file($folder) && preg_match('/\.zip$/i', $folder))) {
            return back()->withInput()->withErrors(['old_folder' => 'Não achei no servidor: '.$folder.' (informe a pasta do site antigo ou o .zip dele).']);
        }

        try {
            $job = SqlImportJob::create($source, $name, [
                'pasta' => $folder ?: null,
                'url' => $data['old_url'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'autor' => $data['user_id'] ?? null,
                'status' => $data['status'],
                'atualizar' => $request->boolean('update_existing'),
                'sem_fotos' => ! $request->boolean('download_images'),
            ]);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['sql_file' => $e->getMessage()]);
        }
        $this->limparEnvio($source);
        ActivityLog::record('import', 'Enviou um backup do banco para importar ('.$name.')');

        return redirect()->route('admin.import.sql.show', ['job' => $job->id] + ($request->boolean('auto') ? ['auto' => 1] : []));
    }

    public function sqlShow(string $job): View
    {
        $found = SqlImportJob::find($job);
        abort_unless($found, 404);

        return view('admin.import.sql', ['job' => $found, 'data' => $found->data()]);
    }

    public function sqlStep(string $job, MediaService $media): JsonResponse
    {
        sem_limite_de_tempo(300);
        aumentar_memoria('1024M');
        $found = SqlImportJob::find($job);
        abort_unless($found, 404);
        $data = $found->run($media);
        if ($data['just_finished'] ?? false) {
            $r = $data['report'];
            ActivityLog::record('import', "Importou o backup {$data['original']}: {$r['created']} novas, {$r['skipped']} puladas");
            Cache::flush();
        }

        return response()->json([
            'busy' => $data['busy'] ?? false,
            'prepared' => $data['prepared'],
            'finished' => $data['finished'],
            'processed' => $data['processed'],
            'total' => $data['total'],
            'report' => $data['report'],
        ]);
    }

    public function sqlDestroy(string $job): RedirectResponse
    {
        $found = SqlImportJob::find($job);
        abort_unless($found, 404);
        $this->limparEnvio((string) ($found->data()['options']['pasta'] ?? ''));
        SqlImportJob::remove($job);

        return redirect()->route('admin.import.index')->with('success', 'Arquivo da importação apagado do servidor. As matérias já importadas continuam no portal.');
    }

    /** Apaga do servidor o arquivo enviado pelo painel (storage/app/importacoes/envios/<id>/) quando já não é preciso. */
    private function limparEnvio(string $path): void
    {
        $base = realpath(ImportUploadController::dir());
        $real = $path !== '' ? realpath($path) : false;
        if ($base && $real && str_starts_with($real, $base.DIRECTORY_SEPARATOR)) {
            $id = explode(DIRECTORY_SEPARATOR, substr($real, strlen($base) + 1))[0];
            if (preg_match('/^[0-9a-f]{16}$/', $id)) {
                File::deleteDirectory(ImportUploadController::dir($id));
            }
        }
    }
}
