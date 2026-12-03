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
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Importar matérias antigas (migração de outro site), mantendo as datas originais. */
class ImportController extends Controller
{
    public function index(): View
    {
        return view('admin.import.index', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'maxUpload' => ini_get('upload_max_filesize'),
        ]);
    }

    public function store(Request $request, Importer $importer): RedirectResponse
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');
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
}
