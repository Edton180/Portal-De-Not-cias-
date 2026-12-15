<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * Feed RSS 2.0 (/feed e /feed/{editoria}): só matérias públicas, só o resumo de cada uma, nomes de autor
 * públicos, texto limpo de caracteres que quebram XML, resposta guardada em cache.
 *
 * O cache é invalidado sozinho quando uma matéria, editoria, autor (nome) ou configuração muda: a chave
 * leva um "número de versão" (`bump()`). Matérias agendadas entram no horário porque o cache nunca vive
 * além da próxima publicação agendada.
 */
final class RssFeed
{
    /** Quantidade fixa de itens: nenhum parâmetro da URL muda isso. */
    public const LIMIT = 30;

    /** Segundos que o feed fica guardado (também é o max-age enviado ao navegador, proxy e CDN). */
    public const TTL = 600;

    private const VERSION_KEY = 'feed.version';

    /** Nomes de login/cargo que não são nome de pessoa: no feed aparece o nome do portal. */
    private const GENERIC_AUTHORS = ['admin', 'administrador', 'administrator', 'root', 'superadmin', 'super admin', 'webmaster', 'sistema', 'system', 'usuario', 'usuário', 'user'];

    /** Faz todos os feeds guardados serem refeitos na próxima visita. */
    public static function bump(): void
    {
        try {
            Cache::forever(self::VERSION_KEY, Str::random(12));
            // os mapas do site (guardados por alguns minutos) também acompanham matérias novas e editadas
            Cache::forget('sitemap.news');
            Cache::forget('sitemap.index');
            Cache::forget('sitemap.pages');
        } catch (Throwable) {
            // cache indisponível: o feed simplesmente não é guardado
        }
    }

    /** O XML pronto (do cache, ou montado agora). */
    public function render(?Category $category = null): string
    {
        $key = $this->key($category);
        if (! $this->cacheable()) {
            return $this->build($category);
        }
        $hit = Cache::get($key);
        if (is_string($hit) && $hit !== '') {
            return $hit;
        }

        try {
            // Quando o cache vence, só uma requisição refaz o feed; as outras esperam um instante e usam o resultado.
            return Cache::lock('feed.build.'.md5($key), 10)->block(3, function () use ($key, $category): string {
                $again = Cache::get($key);

                return is_string($again) && $again !== '' ? $again : $this->store($key, $category);
            });
        } catch (Throwable) {
            return $this->build($category);
        }
    }

    private function store(string $key, ?Category $category): string
    {
        $xml = $this->build($category);
        Cache::put($key, $xml, $this->ttl());

        return $xml;
    }

    /** Até o cache normal ou até a próxima matéria agendada, o que vier primeiro (mínimo 5 s). */
    private function ttl(): int
    {
        $ttl = self::TTL;
        try {
            $next = Post::query()->where('status', PostStatus::Published->value)->where('published_at', '>', now())->min('published_at');
            if ($next) {
                $ttl = min($ttl, max(5, (int) now()->diffInSeconds(Carbon::parse((string) $next), false) + 1));
            }
        } catch (Throwable) {
            // sem a informação, vale o tempo normal
        }

        return $ttl;
    }

    /** A chave leva o endereço em que o feed foi pedido: um Host falso nunca vira o feed de todo mundo. */
    private function key(?Category $category): string
    {
        return 'feed.'.(string) Cache::get(self::VERSION_KEY, '0').'.'.md5(url('/')).'.'.($category?->id ?? 'all');
    }

    /** Só guarda o que foi pedido pelo endereço do próprio site (com ou sem www): impede encher o cache com Hosts inventados. */
    private function cacheable(): bool
    {
        $known = [];
        foreach ([(string) setting('site.url'), (string) config('app.url')] as $u) {
            $h = strtolower((string) parse_url($u, PHP_URL_HOST));
            if ($h !== '') {
                $known[] = $h;
                $known[] = str_starts_with($h, 'www.') ? substr($h, 4) : 'www.'.$h;
            }
        }
        $current = strtolower(request()->getHost());

        return $known === [] || in_array($current, $known, true) || in_array($current, ['localhost', '127.0.0.1'], true);
    }

    private function build(?Category $category): string
    {
        $site = self::clean((string) setting('site.name'), 120) ?: 'Portal de Notícias';
        $ids = null;
        if ($category) {
            $ids = $category->children()->active()->pluck('id')->push($category->id)->all();
        }

        $posts = Post::query()->latestPublished()
            ->select(['id', 'category_id', 'user_id', 'slug', 'title', 'subtitle', 'excerpt', 'cover_path', 'video_url', 'published_at'])
            // só o começo do texto, que basta para o resumo (evita carregar matérias inteiras na memória)
            ->selectRaw('substr(body, 1, 6000) as body')
            ->with(['category:id,name,slug', 'author:id,name'])
            ->when($ids !== null, fn ($q) => $q->whereIn('category_id', $ids))
            ->limit(self::LIMIT)->get();

        $selfUrl = $category ? route('feed.category', $category->slug) : route('feed');
        $items = $posts->map(fn (Post $p): array => [
            'title' => self::clean($p->title, 300),
            'link' => self::url($p->url()),
            'guid' => self::url(route('post.short', $p->id)),
            'date' => $p->published_at->toRssString(),
            'category' => self::clean((string) $p->category?->name, 120),
            'creator' => $this->creator($p, $site),
            'description' => self::clean(strip_tags($p->summary(300)), 300),
            'image' => self::url($p->coverUrl('large')),
        ])->filter(fn (array $i): bool => $i['title'] !== '' && $i['link'] !== null)->values()->all();

        $channel = [
            'title' => $site.($category ? ' - '.self::clean($category->name, 120) : ''),
            'link' => self::url($category ? $category->url() : route('home')) ?? url('/'),
            'self' => self::url($selfUrl) ?? $selfUrl,
            'description' => self::clean((string) ($category?->description ?: setting('seo.description')), 400) ?: $site,
            'built' => now()->toRssString(),
            'ttl' => (int) ceil(self::TTL / 60),
        ];

        return view('site.seo.feed', ['channel' => $channel, 'items' => $items])->render();
    }

    /** Nome público do autor, ou o nome do portal. Nunca e-mail, login genérico, endereço ou número interno. */
    private function creator(Post $p, string $site): string
    {
        $name = self::clean((string) $p->author?->name, 80);
        $lower = mb_strtolower($name);
        if ($name === '' || str_contains($name, '@') || preg_match('~https?://|www\.|^\d+$~i', $name) || in_array($lower, self::GENERIC_AUTHORS, true)) {
            return $site;
        }

        return $name;
    }

    /** Texto simples para o XML: UTF-8 válido, sem caracteres proibidos no XML 1.0, espaços normalizados. O `{{ }}` do Blade faz o escape. */
    public static function clean(?string $text, int $max = 0): string
    {
        $text = mb_scrub((string) $text, 'UTF-8');
        $text = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text);
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $max > 0 ? rtrim(Str::limit($text, $max, '')) : $text;
    }

    /** Só endereços http(s) sem espaços nem aspas/sinais de tag; qualquer outra coisa (javascript:, data:) é descartada. */
    public static function url(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || mb_strlen($url) > 2000 || ! preg_match('#^https?://[^\s<>"\'\\\\\x00-\x1f]+$#i', $url)) {
            return null;
        }

        return $url;
    }
}
