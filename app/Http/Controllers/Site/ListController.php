<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Site;

use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\NewsFeed;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Listas do site: editoria, tag, autor, busca, últimas, mais lidas, vídeos e opinião. */
class ListController extends Controller
{
    private function render(string $title, LengthAwarePaginator $posts, array $extra = []): View
    {
        return view('site.list', array_merge([
            'title' => $title,
            'posts' => $posts,
            'mostRead' => app(NewsFeed::class)->mostRead(5),
            'description' => null,
            'category' => null,
            'color' => null,
        ], $extra));
    }

    private function perPage(): int
    {
        return (int) config('portal.per_page', 18);
    }

    public function category(string $category, NewsFeed $feed): View|RedirectResponse
    {
        $cat = Category::active()->where('slug', $category)->with(['children', 'parent'])->first();
        if (! $cat) {
            // links do site antigo no formato site.com.br/nome-da-materia levam à matéria (301)
            $post = Post::published()->where('slug', $category)->first();
            abort_unless($post, 404);

            return redirect()->to($post->url(), 301);
        }
        $ids = $cat->children->pluck('id')->push($cat->id);

        return $this->render($cat->name, $feed->base()->whereIn('category_id', $ids)->paginate($this->perPage()), [
            'category' => $cat,
            'category' => $cat,
            'description' => $cat->description,
            'color' => $cat->color,
            'feedUrl' => setting('site.rss_enabled') ? route('feed.category', $cat->slug) : null,
            'metaTitle' => $cat->seo_title,
            'metaDescription' => $cat->seo_description ?: $cat->description,
            'context' => ['category_id' => $cat->id],
        ]);
    }

    public function tag(string $slug, NewsFeed $feed): View
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();

        return $this->render('#'.$tag->name, $feed->base()->whereHas('tags', fn ($q) => $q->whereKey($tag->id))->paginate($this->perPage()));
    }

    public function author(string $slug, NewsFeed $feed): View
    {
        $author = User::where('slug', $slug)->where('show_author_page', true)->firstOrFail();

        return $this->render($author->name, $feed->base()->where('user_id', $author->id)->paginate($this->perPage()), [
            'author' => $author,
            'description' => $author->bio,
        ]);
    }

    public function search(Request $request, NewsFeed $feed): View
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $query = $feed->base();
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
            $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('subtitle', 'like', $like)->orWhere('kicker', 'like', $like)->orWhere('body', 'like', $like));
        } else {
            $query->whereRaw('1 = 0');
        }

        return $this->render($q !== '' ? 'Resultados para "'.$q.'"' : 'Busca', $query->paginate($this->perPage())->withQueryString(), [
            'searchTerm' => $q,
            'noindex' => true,
        ]);
    }

    public function latest(NewsFeed $feed): View
    {
        return $this->render('Últimas notícias', $feed->base()->paginate($this->perPage()));
    }

    public function mostRead(NewsFeed $feed): View
    {
        $items = $feed->mostRead(20);

        return $this->render('Mais lidas', new LengthAwarePaginator($items, $items->count(), 20, 1, ['path' => route('most-read')]), ['ranked' => true]);
    }

    public function videos(NewsFeed $feed): View
    {
        return $this->render('Vídeos', $feed->base()->where(fn ($q) => $q->where('type', PostType::Video->value)->orWhereNotNull('video_url'))->paginate($this->perPage()));
    }

    public function opinion(NewsFeed $feed): View
    {
        return $this->render('Opinião', $feed->base()->where('type', PostType::Opinion->value)->paginate($this->perPage()), ['opinion' => true]);
    }
}
