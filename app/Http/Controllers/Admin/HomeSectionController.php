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
use App\Models\HomeSection;
use App\Models\Tag;
use App\Support\HomePresets;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Construtor da página inicial: seções que podem ser criadas, editadas, ligadas/desligadas e arrastadas. */
class HomeSectionController extends Controller
{
    public function index(): View
    {
        return view('admin.home.index', [
            'sections' => HomeSection::with('category')->orderBy('position')->get(),
            'categories' => Category::orderBy('name')->get(['id', 'name', 'parent_id']),
            'tags' => Tag::orderBy('name')->get(['name', 'slug']),
            'presets' => HomePresets::list(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['position'] = (int) HomeSection::max('position') + 1;
        HomeSection::create($data);

        return redirect()->route('admin.home.index')->with('success', 'Seção adicionada no fim da página. Arraste para mudar a posição.');
    }

    public function update(Request $request, HomeSection $section): RedirectResponse
    {
        $section->update($this->validated($request));

        return back()->with('success', 'Seção atualizada.');
    }

    public function toggle(HomeSection $section): RedirectResponse
    {
        $section->update(['is_active' => ! $section->is_active]);

        return back()->with('success', $section->is_active ? 'Seção ligada.' : 'Seção desligada (não aparece no site).');
    }

    public function destroy(HomeSection $section): RedirectResponse
    {
        $section->delete();

        return back()->with('success', 'Seção removida.');
    }

    public function reorder(Request $request): JsonResponse
    {
        foreach ((array) $request->input('ids', []) as $i => $id) {
            HomeSection::whereKey((int) $id)->update(['position' => $i + 1]);
        }

        return response()->json(['ok' => true]);
    }

    public function preset(Request $request): RedirectResponse
    {
        $data = $request->validate(['preset' => ['required', Rule::in(array_keys(HomePresets::list()))]]);
        HomePresets::apply($data['preset']);
        ActivityLog::record('update', 'Aplicou o modelo de página inicial "'.HomePresets::list()[$data['preset']]['label'].'"');

        return back()->with('success', 'Modelo aplicado. Ajuste as seções como quiser.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(HomeSection::TYPES))],
            'title' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'required_if:type,category', 'exists:categories,id'],
            'options.count' => ['nullable', 'integer', 'min:1', 'max:30'],
            'options.style' => ['nullable', 'string', 'max:20'],
            'options.columns' => ['nullable', 'integer', 'in:2,3,4'],
            'options.position' => ['nullable', Rule::in(array_keys(config('ads.positions')))],
            'options.tag' => ['nullable', 'required_if:type,tag', 'string', 'max:120'],
            'options.color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'options.text' => ['nullable', 'string', 'max:300'],
            'options.html' => ['nullable', 'string', 'max:20000'],
        ], ['category_id.required_if' => 'Escolha a editoria do bloco.', 'options.tag.required_if' => 'Escolha o assunto (tag) do bloco.']);

        $options = array_filter((array) ($data['options'] ?? []), fn ($v) => $v !== null && $v !== '');
        if ($request->boolean('options.hide_title')) {
            $options['hide_title'] = true;
        }
        if (isset($options['html'])) {
            $options['html'] = HtmlSanitizer::clean($options['html']);
        }

        return [
            'type' => $data['type'],
            'title' => $data['title'] ?? null,
            'category_id' => $data['type'] === 'category' ? $data['category_id'] : null,
            'options' => $options,
            'is_active' => true,
        ];
    }
}
