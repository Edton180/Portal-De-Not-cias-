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
use App\Services\SourceImporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Adicionar em massa: cole vários links de matérias e o portal monta cada uma (título, texto, foto). */
class BulkImportController extends Controller
{
    public const MAX_PER_SEND = 50;

    public function index(): View
    {
        return view('admin.bulk.index', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'results' => session('bulk_results', []),
            'max' => self::MAX_PER_SEND,
        ]);
    }

    public function store(Request $request, SourceImporter $importer): RedirectResponse
    {
        $data = $request->validate([
            'urls' => ['required', 'string', 'max:100000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:draft,review,published'],
            'credit_name' => ['nullable', 'string', 'max:150'],
        ], [], ['urls' => 'links']);

        preg_match_all('#https?://[^\s<>"\']+#i', $data['urls'], $m);
        $urls = array_values(array_unique(array_map(fn ($u) => rtrim($u, '.,;)'), $m[0])));
        if ($urls === []) {
            return back()->withInput()->withErrors(['urls' => 'Nenhum link encontrado. Cole um endereço por linha, começando com https://']);
        }
        $rest = array_slice($urls, self::MAX_PER_SEND);
        $urls = array_slice($urls, 0, self::MAX_PER_SEND);

        @set_time_limit(0);
        $results = $importer->bulk($urls, [
            'category_id' => $data['category_id'] ?? null,
            'user_id' => $data['user_id'] ?? $request->user()->id,
            'status' => $data['status'],
            'download_images' => $request->boolean('download_images'),
            'credit_source' => $request->boolean('credit_source'),
            'credit_name' => $data['credit_name'] ?? null,
            'keep_date' => $request->boolean('keep_date'),
            'update_existing' => $request->boolean('update_existing'),
            'show_updated' => false,
        ]);
        $ok = count(array_filter($results, fn ($r) => $r['ok']));
        ActivityLog::record('import', "Adicionou em massa {$ok} de ".count($results).' matéria(s) por link');

        $redirect = redirect()->route('admin.bulk.index')->with('bulk_results', $results)
            ->with('success', "{$ok} de ".count($results).' matéria(s) adicionada(s).');
        if ($rest) {
            $redirect->withInput(['urls' => implode("\n", $rest)] + $request->except('urls', '_token'))
                ->with('bulk_rest', count($rest));
        }

        return $redirect;
    }
}
