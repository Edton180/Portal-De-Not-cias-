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
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Support\Organizador;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Painel › Organizar matérias: coloca matérias antigas na editoria e nas tags certas. */
class OrganizarController extends Controller
{
    private const ESCOPOS = [
        'sem_editoria' => 'Matérias sem editoria',
        'sem_tags' => 'Matérias sem nenhuma tag',
        'todas' => 'Todas as matérias (só acrescenta tags e preenche editoria vazia)',
    ];

    public function index(Request $request): View
    {
        $f = $this->filtros($request);
        $lote = null;
        if ($request->boolean('ver')) {
            $lote = (new Organizador($f['regioes']))->lote($f['escopo'], $f['depois'], $f['trocar']);
        }

        return view('admin.organizar.index', [
            'f' => $f,
            'escopos' => self::ESCOPOS,
            'lote' => $lote,
            'total' => Post::count(),
            'semEditoria' => Post::whereNull('category_id')->count(),
            'semTags' => Post::doesntHave('tags')->count(),
            'editorias' => Category::where('is_active', true)->count(),
            'tags' => Tag::count(),
        ]);
    }

    /** Aplica as sugestões marcadas na tela. */
    public function aplicar(Request $request): RedirectResponse
    {
        $f = $this->filtros($request);
        $ids = array_map('intval', (array) $request->input('ids', []));
        $org = new Organizador($f['regioes']);
        $n = 0;
        foreach (Post::query()->with(['category', 'tags'])->whereIn('id', $ids)->get() as $p) {
            $s = $org->analisar($p, $f['trocar']);
            if ($s['categoria'] || $s['tags']) {
                $org->aplicar($p, $s);
                $n++;
            }
        }
        Organizador::terminou();

        return redirect()->route('admin.organizar.index', $this->volta($f, (int) $request->input('proximo') ?: $f['depois'], true))
            ->with('success', $n.' matéria(s) organizada(s). Abaixo, o próximo lote.');
    }

    /** Aplica sozinho em um lote grande (até 600 matérias por clique). */
    public function automatico(Request $request): RedirectResponse
    {
        $f = $this->filtros($request);
        $org = new Organizador($f['regioes']);
        $n = 0;
        $lote = $org->lote($f['escopo'], $f['depois'], $f['trocar'], 600, 600);
        foreach ($lote['linhas'] as $l) {
            $org->aplicar($l['post'], $l['sugestao']);
            $n++;
        }
        Organizador::terminou();
        $msg = $n.' matéria(s) organizada(s) neste lote.';
        if ($lote['fim'] || $lote['cursor'] === null) {
            return redirect()->route('admin.organizar.index', $this->volta($f, null, false))->with('success', $msg.' Terminou: não há mais matérias nesse grupo.');
        }

        return redirect()->route('admin.organizar.index', $this->volta($f, $lote['cursor'], false))->with('success', $msg.' Ainda há mais: clique em "Organizar tudo sozinho" de novo para continuar.');
    }

    /** @return array{escopo: string, depois: ?int, trocar: bool, regioes: list<string>, regioes_texto: string} */
    private function filtros(Request $request): array
    {
        $escopo = array_key_exists((string) $request->input('escopo'), self::ESCOPOS) ? (string) $request->input('escopo') : 'sem_editoria';
        if ($request->has('regioes')) {
            $texto = mb_substr(trim((string) $request->input('regioes')), 0, 1500);
            Settings::set(['organizar.regioes' => $texto]);
        } else {
            $texto = (string) setting('organizar.regioes', '');
        }
        $regioes = array_values(array_filter(array_map('trim', preg_split('/[,\n;]+/', $texto) ?: [])));

        return [
            'escopo' => $escopo,
            'depois' => $request->integer('depois') ?: null,
            'trocar' => $request->boolean('trocar'),
            'regioes' => $regioes,
            'regioes_texto' => $texto,
        ];
    }

    /** @return array<string, mixed> */
    private function volta(array $f, ?int $depois, bool $ver): array
    {
        return array_filter(['escopo' => $f['escopo'], 'depois' => $depois, 'trocar' => $f['trocar'] ? 1 : null, 'ver' => $ver ? 1 : null]);
    }
}
