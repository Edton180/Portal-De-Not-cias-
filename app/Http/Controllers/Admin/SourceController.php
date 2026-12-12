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
use App\Models\ImportSource;
use App\Models\User;
use App\Services\SourceImporter;
use App\Support\ServerMonitor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Fontes automáticas: sites de onde o portal traz matérias sozinho. */
class SourceController extends Controller
{
    public function index(): View
    {
        return view('admin.sources.index', [
            'sources' => ImportSource::with('category:id,name')->withCount('posts')->orderBy('name')->get(),
            'cron' => ServerMonitor::lastBeat(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new ImportSource([
            'url' => (string) $request->query('url', ''),
            'type' => (string) $request->query('type', 'rss'),
            'name' => (string) $request->query('name', ''),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $source = ImportSource::create($this->validated($request));
        ActivityLog::record('import', 'Cadastrou a fonte automática '.$source->name);

        return redirect()->route('admin.sources.edit', $source)->with('success', 'Fonte cadastrada. Use "Testar" para ver o que ela vai trazer antes de ligar.');
    }

    public function edit(ImportSource $source): View
    {
        return $this->form($source);
    }

    public function update(Request $request, ImportSource $source): RedirectResponse
    {
        $source->update($this->validated($request));
        ActivityLog::record('import', 'Alterou a fonte automática '.$source->name);

        return back()->with('success', 'Fonte salva.');
    }

    public function destroy(ImportSource $source): RedirectResponse
    {
        $name = $source->name;
        $source->delete();
        ActivityLog::record('import', 'Excluiu a fonte automática '.$name);

        return redirect()->route('admin.sources.index')->with('success', 'Fonte excluída. As matérias que ela trouxe continuam no portal.');
    }

    public function test(ImportSource $source, SourceImporter $importer): View
    {
        return $this->form($source, $importer->test($source));
    }

    public function run(ImportSource $source, SourceImporter $importer): RedirectResponse
    {
        $r = $importer->run($source);
        ActivityLog::record('import', "Executou a fonte {$source->name}: {$r['created']} nova(s)");
        $msg = $r['created'] ? "{$r['created']} matéria(s) nova(s) trazida(s) de {$source->name}." : "Nenhuma matéria nova em {$source->name}.";

        return back()->with('success', $msg)->with('import_errors', array_slice($r['errors'], 0, 20));
    }

    /**
     * "Buscar agora" em etapas: traz no máximo 5 matérias por pedido. O navegador repete o pedido até acabar
     * (pending = 0) ou até uma etapa não trazer nada, sem estourar o tempo máximo do servidor.
     */
    public function runStep(ImportSource $source, SourceImporter $importer): JsonResponse
    {
        $r = $importer->run($source, min(5, $source->max_per_run));
        if ($r['created'] > 0) {
            ActivityLog::record('import', "Buscou na fonte {$source->name}: {$r['created']} nova(s)");
        }

        return response()->json([
            'created' => $r['created'],
            'skipped' => $r['skipped'],
            'pending' => $r['pending'],
            'errors' => array_slice($r['errors'], 0, 10),
            'status' => (string) $source->fresh()->last_status,
        ]);
    }

    public function toggle(ImportSource $source): RedirectResponse
    {
        $source->update(['is_active' => ! $source->is_active]);

        return back()->with('success', $source->is_active ? 'Fonte ligada.' : 'Fonte pausada.');
    }

    private function form(ImportSource $source, ?array $test = null): View
    {
        return view('admin.sources.form', [
            'source' => $source,
            'test' => $test,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_keys(ImportSource::TYPES))],
            'url' => ['required', 'url', 'max:1000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:draft,review,published'],
            'frequency' => ['required', Rule::in(array_keys(ImportSource::FREQUENCIES))],
            'max_per_run' => ['required', 'integer', 'between:1,50'],
            'credit_name' => ['nullable', 'string', 'max:150'],
            'include_words' => ['nullable', 'string', 'max:500'],
            'exclude_words' => ['nullable', 'string', 'max:500'],
            'remove_selectors' => ['nullable', 'string', 'max:500'],
        ], [], ['url' => 'endereço', 'max_per_run' => 'máximo por vez']);

        foreach (['full_text', 'download_images', 'credit_source', 'keep_date', 'is_active'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }
}
