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
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\NewsFeed;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Menus do site: principal (as abas de editorias, com submenus), barra do topo e rodapé.
 * Sem itens no menu principal, o site mostra as editorias marcadas "aparece no menu".
 */
class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $location = array_key_exists((string) $request->query('local'), MenuItem::LOCATIONS) ? (string) $request->query('local') : 'header';

        return view('admin.menus.index', [
            'location' => $location,
            'items' => MenuItem::where('location', $location)->whereNull('parent_id')->with(['children.category', 'children.page', 'category', 'page'])->orderBy('position')->get(),
            'categories' => Category::orderBy('name')->get(['id', 'name', 'parent_id']),
            'pages' => Page::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['position'] = (int) MenuItem::where('location', $data['location'])->where('parent_id', $data['parent_id'] ?? null)->max('position') + 1;
        MenuItem::create($data);
        NewsFeed::flushCaches();

        return redirect()->route('admin.menus.index', ['local' => $data['location']])->with('success', 'Item adicionado ao menu.');
    }

    public function update(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $menuItem->update($this->validated($request, $menuItem));
        NewsFeed::flushCaches();

        return back()->with('success', 'Item atualizado.');
    }

    public function destroy(MenuItem $menuItem): RedirectResponse
    {
        $menuItem->delete();
        NewsFeed::flushCaches();

        return back()->with('success', 'Item removido.');
    }

    public function reorder(Request $request): JsonResponse
    {
        foreach ((array) $request->input('ids', []) as $i => $id) {
            MenuItem::whereKey((int) $id)->update(['position' => $i + 1]);
        }
        NewsFeed::flushCaches();

        return response()->json(['ok' => true]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?MenuItem $item = null): array
    {
        $data = $request->validate([
            'location' => ['required', Rule::in(array_keys(MenuItem::LOCATIONS))],
            'parent_id' => ['nullable', 'exists:menu_items,id'],
            'link_type' => ['required', 'in:category,page,url'],
            'category_id' => ['nullable', 'required_if:link_type,category', 'exists:categories,id'],
            'page_id' => ['nullable', 'required_if:link_type,page', 'exists:pages,id'],
            'url' => ['nullable', 'required_if:link_type,url', 'string', 'max:255', 'regex:#^(https?://|/)#'],
            'label' => ['nullable', 'string', 'max:80'],
        ], ['url.regex' => 'O link deve começar com https:// ou com / (endereço do próprio site).']);

        $label = $data['label'] ?? null;
        if (! $label) {
            $label = match ($data['link_type']) {
                'category' => Category::find($data['category_id'])?->name,
                'page' => Page::find($data['page_id'])?->title,
                default => $data['url'],
            };
        }
        if ($item && ($data['parent_id'] ?? null) == $item->id) {
            $data['parent_id'] = null;
        }

        return [
            'location' => $data['location'],
            'parent_id' => $data['parent_id'] ?? null,
            'label' => (string) $label,
            'category_id' => $data['link_type'] === 'category' ? $data['category_id'] : null,
            'page_id' => $data['link_type'] === 'page' ? $data['page_id'] : null,
            'url' => $data['link_type'] === 'url' ? $data['url'] : null,
            'new_tab' => $request->boolean('new_tab'),
        ];
    }
}
