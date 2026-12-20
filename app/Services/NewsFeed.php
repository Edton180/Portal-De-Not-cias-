<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Enums\PostType;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Consultas de notícias usadas pelas telas do site (página inicial, coluna lateral, menus). */
final class NewsFeed
{
    /** @var list<int> notícias já mostradas na página, para não repetir nos blocos de baixo */
    private array $used = [];

    public function base(): Builder
    {
        return Post::query()->latestPublished()->with(['category', 'author']);
    }

    public function markUsed(iterable $posts): void
    {
        foreach ($posts as $p) {
            $this->used[] = $p->id;
        }
    }

    public function withoutUsed(Builder $q): Builder
    {
        return $this->used === [] ? $q : $q->whereNotIn('posts.id', $this->used);
    }

    /** Manchetes: marcadas como manchete; sem nenhuma, as mais recentes com imagem. */
    public function headlines(int $limit = 5): Collection
    {
        $items = $this->base()->where('is_headline', true)->limit($limit)->get();
        if ($items->count() < $limit) {
            $more = $this->base()->whereNotIn('id', $items->pluck('id'))->whereNotNull('cover_path')->limit($limit - $items->count())->get();
            $items = $items->concat($more);
        }
        $this->markUsed($items);

        return $items;
    }

    public function featured(int $limit = 6): Collection
    {
        $items = $this->withoutUsed($this->base()->where('is_featured', true))->limit($limit)->get();
        if ($items->count() < $limit) {
            $items = $items->concat($this->withoutUsed($this->base())->whereNotIn('id', $items->pluck('id'))->limit($limit - $items->count())->get());
        }
        $this->markUsed($items);

        return $items;
    }

    /** Últimas notícias. Na página inicial, sem repetir as que já apareceram nas manchetes. */
    public function latest(int $limit = 10, bool $skipUsed = false): Collection
    {
        $items = ($skipUsed ? $this->withoutUsed($this->base()) : $this->base())->limit($limit)->get();
        if ($skipUsed) {
            $this->markUsed($items);
        }

        return $items;
    }

    public function breaking(): Collection
    {
        if (! (bool) setting('home.breaking_enabled', true)) {
            return collect();
        }

        return Post::query()->latestPublished()->where('is_breaking', true)
            ->where(fn ($q) => $q->whereNull('breaking_until')->orWhere('breaking_until', '>', now()))
            ->with('category')->limit(5)->get();
    }

    public function mostRead(int $limit = 5): Collection
    {
        $days = max(1, (int) setting('home.most_read_days', 7));

        // o cache guarda só os ids (o cache do Laravel não guarda objetos por segurança)
        $cached = Cache::remember('most_read.'.$days.'.'.$limit, 600, function () use ($days, $limit): array {
            $ids = DB::table('post_views_daily')
                ->where('day', '>=', now()->subDays($days)->toDateString())
                ->groupBy('post_id')->orderByRaw('SUM(views) DESC')->limit($limit * 2)->pluck('post_id')->all();
            $posts = $ids ? $this->base()->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))->values() : collect();
            if ($posts->count() < $limit) {
                $posts = $posts->concat($this->base()->whereNotIn('id', $posts->pluck('id'))->reorder()->orderByDesc('views')->limit($limit - $posts->count())->get());
            }

            return $posts->take($limit)->pluck('id')->all();
        });
        $posts = $this->base()->whereIn('id', $cached)->get();

        return $posts->sortBy(fn ($p) => array_search($p->id, $cached))->values();
    }

    public function byCategory(Category $category, int $limit = 5): Collection
    {
        $ids = $category->children->pluck('id')->push($category->id)->all();
        $items = $this->withoutUsed($this->base()->whereIn('category_id', $ids))->limit($limit)->get();
        $this->markUsed($items);

        return $items;
    }

    public function ofType(PostType $type, int $limit = 4): Collection
    {
        return $this->base()->where('type', $type->value)->limit($limit)->get();
    }

    public function related(Post $post, int $limit = 4): Collection
    {
        $tagIds = $post->tags->pluck('id');
        $q = $this->base()->where('posts.id', '!=', $post->id);
        $items = $tagIds->isNotEmpty()
            ? (clone $q)->whereHas('tags', fn ($t) => $t->whereIn('tags.id', $tagIds))->limit($limit)->get()
            : collect();
        if ($items->count() < $limit && $post->category_id) {
            $items = $items->concat((clone $q)->where('category_id', $post->category_id)->whereNotIn('posts.id', $items->pluck('id'))->limit($limit - $items->count())->get());
        }

        return $items->take($limit)->values();
    }

    /** Editorias que aparecem na página inicial, na ordem definida no painel. */
    public function homeCategories(): Collection
    {
        return Category::active()->whereNull('parent_id')->where('show_on_home', true)->with('children')->orderBy('position')->orderBy('name')->get();
    }

    /** Menu principal: os itens montados em Painel › Menus ou, sem nenhum, as editorias marcadas (com subeditorias). */
    public function menu(string $location = 'header'): Collection
    {
        $toObjects = fn (array $rows) => collect($rows)->map(function (array $r) {
            $r['children'] = array_map(fn (array $c) => (object) $c, $r['children'] ?? []);

            return (object) $r;
        });

        return $toObjects(Cache::remember('menu.'.$location, 300, function () use ($location): array {
            $items = MenuItem::where('location', $location)->whereNull('parent_id')
                ->with(['category', 'page', 'children.category', 'children.page'])->orderBy('position')->get();
            if ($items->isEmpty() && $location === 'header') {
                return Category::active()->whereNull('parent_id')->where('show_in_menu', true)
                    ->with(['children' => fn ($q) => $q->where('is_active', true)->where('show_in_menu', true)])
                    ->orderBy('position')->get()
                    ->map(fn (Category $c) => [
                        'label' => $c->name, 'href' => $c->url(), 'new_tab' => false, 'color' => $c->color,
                        'children' => $c->children->map(fn (Category $ch) => ['label' => $ch->name, 'href' => $ch->url(), 'new_tab' => false])->all(),
                    ])->all();
            }

            return $items->map(fn (MenuItem $i) => [
                'label' => $i->label, 'href' => $i->href(), 'new_tab' => $i->new_tab, 'color' => $i->category?->color,
                'children' => $i->children->map(fn (MenuItem $ch) => ['label' => $ch->label, 'href' => $ch->href(), 'new_tab' => $ch->new_tab])->all(),
            ])->all();
        }));
    }

    public function footerPages(): Collection
    {
        return collect(Cache::remember('footer.pages', 300, fn (): array => Page::where('is_published', true)->where('show_in_footer', true)->orderBy('position')->orderBy('title')->get(['title', 'slug'])->toArray()))
            ->map(fn (array $p) => (object) $p);
    }

    public static function flushCaches(): void
    {
        Cache::forget('footer.legal');
        foreach (['menu.header', 'menu.top', 'menu.footer', 'footer.pages'] as $k) {
            Cache::forget($k);
        }
    }
}
