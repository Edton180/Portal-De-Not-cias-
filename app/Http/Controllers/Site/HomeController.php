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
use App\Models\HomeSection;
use App\Models\Post;
use App\Models\Tag;
use App\Services\NewsFeed;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/** Página inicial: as seções montadas em Painel › Página inicial, na ordem escolhida. */
class HomeController extends Controller
{
    public function index(NewsFeed $feed): View
    {
        $sections = HomeSection::where('is_active', true)->with('category.children')->orderBy('position')->get();

        $blocks = $sections->map(fn (HomeSection $s) => (object) [
            'section' => $s,
            'items' => $this->items($s, $feed),
        ])->filter(fn ($b) => ! in_array($b->section->type, ['headlines', 'featured', 'latest', 'most_read', 'category', 'tag', 'videos', 'opinion', 'live'], true) || $b->items->isNotEmpty());

        return view('site.home', ['blocks' => $blocks]);
    }

    private function items(HomeSection $s, NewsFeed $feed): Collection
    {
        $count = max(1, min(30, (int) $s->option('count', 5)));

        return match ($s->type) {
            'headlines' => $feed->headlines(max(3, $count)),
            'featured' => $feed->featured($count),
            'latest' => $feed->latest($count, true),
            'most_read' => $feed->mostRead($count),
            'category' => $s->category ? $feed->byCategory($s->category, $count) : collect(),
            'tag' => ($tag = Tag::where('slug', (string) $s->option('tag'))->first())
                ? $feed->base()->whereHas('tags', fn ($q) => $q->whereKey($tag->id))->limit($count)->get()
                : collect(),
            'videos' => $feed->ofType(PostType::Video, $count)->whenEmpty(fn () => $feed->base()->whereNotNull('video_url')->limit($count)->get()),
            'opinion' => $feed->ofType(PostType::Opinion, $count),
            'live' => Post::query()->latestPublished()->where('type', PostType::Live->value)->where('published_at', '>=', now()->subDays(3))->with('category')->limit($count)->get(),
            default => collect(),
        };
    }
}
