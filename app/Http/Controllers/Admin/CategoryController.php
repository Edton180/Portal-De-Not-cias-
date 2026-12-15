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
use App\Services\NewsFeed;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Editorias (e subeditorias, como Região › cidades). A ordem aqui é a ordem do menu. */
class CategoryController extends Controller
{
    /** Endereços que não podem virar editoria porque já são telas do site. */
    public const RESERVED = ['painel', 'entrar', 'sair', 'install', 'busca', 'feed', 'tag', 'autor', 'pagina', 'contato', 'videos', 'opiniao', 'n', 'publicidade', 'newsletter', 'ultimas-noticias', 'radio', 'tv-ao-vivo', 'mais-lidas', 'envie-sua-noticia', 'up', 'uploads', 'css', 'js', 'esqueci-a-senha', 'redefinir-senha', 'robots', 'sitemap'];

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::whereNull('parent_id')->with(['children' => fn ($q) => $q->withCount('posts')])->withCount('posts')->orderBy('position')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true, 'show_in_menu' => true, 'show_on_home' => true, 'home_style' => 'grade']), 'parents' => $this->parents()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cat = Category::create($this->validated($request) + ['position' => (int) Category::max('position') + 1]);
        ActivityLog::record('create', 'Criou a editoria '.$cat->name, $cat);
        NewsFeed::flushCaches();

        return redirect()->route('admin.categories.index')->with('success', 'Editoria criada.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category, 'parents' => $this->parents($category->id)]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));
        NewsFeed::flushCaches();

        return redirect()->route('admin.categories.index')->with('success', 'Editoria atualizada.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $target = (int) $request->input('move_to');
        if ($category->posts()->exists()) {
            if (! $target || $target === $category->id || ! Category::whereKey($target)->exists()) {
                return back()->withErrors(['move_to' => 'Escolha para qual editoria mover as notícias de "'.$category->name.'" antes de excluir.']);
            }
            $category->posts()->update(['category_id' => $target]);
        }
        $category->children()->update(['parent_id' => $category->parent_id]);
        $category->delete();
        NewsFeed::flushCaches();

        return redirect()->route('admin.categories.index')->with('success', 'Editoria excluída.');
    }

    public function reorder(Request $request): JsonResponse
    {
        foreach ((array) $request->input('ids', []) as $i => $id) {
            Category::whereKey((int) $id)->update(['position' => $i + 1]);
        }
        NewsFeed::flushCaches();

        return response()->json(['ok' => true]);
    }

    private function parents(?int $except = null)
    {
        return Category::whereNull('parent_id')->when($except, fn ($q) => $q->where('id', '!=', $except))->orderBy('name')->get(['id', 'name']);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:80', Rule::unique('categories')->ignore($category?->id), Rule::notIn(self::RESERVED)],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'home_style' => ['required', Rule::in(array_keys(Category::HOME_STYLES))],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:300'],
        ], ['slug.not_in' => 'Esse endereço é usado pelo sistema. Escolha outro.'], ['name' => 'nome', 'slug' => 'endereço']);

        return $data + [
            'show_in_menu' => $request->boolean('show_in_menu'),
            'show_on_home' => $request->boolean('show_on_home'),
            'is_active' => $request->boolean('is_active'),
            'no_ads' => $request->boolean('no_ads'),
        ];
    }
}
