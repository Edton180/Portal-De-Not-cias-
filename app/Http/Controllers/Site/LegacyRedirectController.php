<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Links do site antigo (páginas .php) levam para o lugar certo no portal novo, com redirecionamento
 * permanente (301): quem chega pelo Google ou por um link compartilhado não cai numa página de erro.
 */
class LegacyRedirectController extends Controller
{
    /** Páginas de lista do site antigo: noticias.php?id=N é a editoria N. */
    private const CATEGORY_PAGES = ['noticias', 'categoria', 'categorias', 'editoria', 'secao'];

    public function __invoke(Request $request, string $page): RedirectResponse
    {
        $page = Str::lower($page);
        $id = (int) $request->query('id', $request->query('noticia', 0));
        $slug = Str::slug((string) $request->query('slug', $request->query('s', '')));

        if (in_array($page, self::CATEGORY_PAGES, true) && $id > 0) {
            $map = (array) setting('legado.editorias', []);
            $category = isset($map[$id]) ? Category::find((int) $map[$id]) : null;

            return redirect()->to($category ? route('category.show', $category) : route('latest'), 301);
        }
        $post = null;
        if ($slug !== '') {
            $post = Post::published()->where('slug', $slug)->first();
        }
        if (! $post && $id > 0) {
            $post = Post::published()->where('legacy_ref', 'portalhs:'.$id)->first();
        }
        if ($post) {
            return redirect()->to($post->url(), 301);
        }

        return redirect()->to(in_array($page, ['index', 'home', 'inicio'], true) ? route('home') : route('latest'), 301);
    }
}
