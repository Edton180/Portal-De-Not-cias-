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
use App\Models\Page;
use App\Services\NewsFeed;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Páginas institucionais: Quem somos, Expediente, Anuncie, Política de privacidade... */
class PageController extends Controller
{
    public function index(): View
    {
        return view('admin.pages.index', ['pages' => Page::orderBy('position')->orderBy('title')->get()]);
    }

    public function create(): View
    {
        return view('admin.pages.form', ['page' => new Page(['is_published' => true, 'show_in_footer' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Page::create($this->validated($request));
        NewsFeed::flushCaches();

        return redirect()->route('admin.pages.index')->with('success', 'Página criada.');
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.form', ['page' => $page]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $page->update($this->validated($request, $page));
        NewsFeed::flushCaches();

        return back()->with('success', 'Página atualizada.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();
        NewsFeed::flushCaches();

        return redirect()->route('admin.pages.index')->with('success', 'Página excluída.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Page $page = null): array
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('title')))]);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', Rule::unique('pages')->ignore($page?->id)],
            'body' => ['nullable', 'string'],
            'position' => ['nullable', 'integer'],
            'seo_description' => ['nullable', 'string', 'max:300'],
        ]);
        $data['body'] = HtmlSanitizer::clean($data['body'] ?? '');
        $data['position'] = (int) ($data['position'] ?? 0);

        return $data + ['is_published' => $request->boolean('is_published'), 'show_in_footer' => $request->boolean('show_in_footer')];
    }
}
