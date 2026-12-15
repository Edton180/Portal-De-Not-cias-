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
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TagController extends Controller
{
    public function index(Request $request): View
    {
        $q = Tag::withCount('posts')->orderByDesc('posts_count')->orderBy('name');
        if ($term = trim((string) $request->query('q'))) {
            $q->where('name', 'like', "%{$term}%");
        }

        return view('admin.tags.index', ['tags' => $q->paginate(50)->withQueryString()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);
        Tag::firstOrCreate(['slug' => Str::slug($data['name'])], ['name' => $data['name']]);

        return back()->with('success', 'Tag criada.');
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);
        $slug = Str::slug($data['name']);
        $other = Tag::where('slug', $slug)->where('id', '!=', $tag->id)->first();
        if ($other) {
            // juntar duas tags iguais
            $ids = $tag->posts()->pluck('posts.id');
            $other->posts()->syncWithoutDetaching($ids);
            $tag->delete();

            return back()->with('success', 'Tags juntadas em "'.$other->name.'".');
        }
        $tag->update(['name' => $data['name'], 'slug' => $slug]);

        return back()->with('success', 'Tag atualizada.');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $tag->delete();

        return back()->with('success', 'Tag excluída.');
    }
}
