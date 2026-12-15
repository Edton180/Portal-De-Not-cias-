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
use App\Models\Page;
use App\Models\Post;
use App\Services\RssFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** robots.txt, ads.txt, mapas do site (incluindo o do Google Notícias), RSS e manifesto. */
class SeoController extends Controller
{
    private const PER_SITEMAP = 2000;

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /painel',
            'Disallow: /entrar',
            'Disallow: /busca',
            'Disallow: /install',
            'Disallow: /publicidade/',
            '',
            'Sitemap: '.route('sitemap'),
            'Sitemap: '.route('sitemap.news'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Arquivo de vendedores autorizados exigido pelo AdSense e pelas redes de anúncio. */
    public function adsTxt(): Response
    {
        $txt = trim((string) setting('ads.txt'));
        $client = trim((string) setting('ads.adsense_client'));
        if ($client !== '') {
            $pub = str_replace('ca-', '', $client);
            // o AdSense só paga bem com a linha dele no ads.txt: se o texto personalizado não tiver, entra no topo
            if (! preg_match('/^\s*google\.com\s*,\s*'.preg_quote($pub, '/').'\s*,/mi', $txt)) {
                $txt = trim('google.com, '.$pub.', DIRECT, f08c47fec0942fa0'."\n".$txt);
            }
        }
        abort_if($txt === '', 404);

        return response($txt."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Arquivo de verificação (ex.: google1a2b3c.html) cadastrado no painel; qualquer outro nome responde "não encontrado". */
    public function verificacao(string $arquivo): Response
    {
        $conteudo = \App\Support\Verificacao::arquivos((string) setting('seo.verify_files'))['arquivos'][$arquivo] ?? null;
        abort_if($conteudo === null, 404);
        $tipo = str_ends_with($arquivo, '.xml') ? 'application/xml' : (str_ends_with($arquivo, '.txt') ? 'text/plain' : 'text/html');

        return response($conteudo, 200, ['Content-Type' => $tipo.'; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function sitemapIndex(): Response
    {
        $xml = Cache::remember('sitemap.index', 900, function (): string {
            $pages = max(1, (int) ceil(Post::published()->count() / self::PER_SITEMAP));

            return view('site.seo.sitemap-index', ['pages' => $pages])->render();
        });

        return $this->xml($xml);
    }

    /** Google Notícias: só as matérias dos últimos 2 dias. */
    public function newsSitemap(): Response
    {
        $xml = Cache::remember('sitemap.news', 300, function (): string {
            $posts = Post::published()->where('published_at', '>=', now()->subDays(2))->with('category')->latest('published_at')->limit(1000)->get();

            return view('site.seo.sitemap-news', ['posts' => $posts])->render();
        });

        return $this->xml($xml);
    }

    public function postsSitemap(int $page): Response
    {
        $xml = Cache::remember('sitemap.posts.'.$page, 900, function () use ($page) {
            $posts = Post::published()->with('category')->orderByDesc('published_at')
                ->skip(($page - 1) * self::PER_SITEMAP)->take(self::PER_SITEMAP)->get(['id', 'slug', 'category_id', 'updated_at', 'published_at', 'cover_path', 'title']);
            abort_if($posts->isEmpty() && $page > 1, 404);

            return view('site.seo.sitemap-posts', ['posts' => $posts])->render();
        });

        return $this->xml($xml);
    }

    public function pagesSitemap(): Response
    {
        return $this->xml(Cache::remember('sitemap.pages', 900, fn (): string => view('site.seo.sitemap-pages', [
            'categories' => Category::active()->get(),
            'pages' => Page::where('is_published', true)->get(),
        ])->render()));
    }

    /**
     * Feed RSS 2.0. Montado e guardado em cache pelo RssFeed; a URL não aceita parâmetro nenhum
     * (a query string é ignorada), e o cabeçalho deixa navegador, proxy e CDN guardarem a resposta.
     */
    public function feed(Request $request, RssFeed $feed, ?Category $category = null): Response
    {
        // desligado em Configurações › SEO e Google: o feed deixa de existir para o público
        abort_unless((bool) setting('site.rss_enabled'), 404);
        abort_if($category && ! $category->is_active, 404);

        $xml = $feed->render($category);
        $response = response($xml, 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age='.RssFeed::TTL.', s-maxage='.RssFeed::TTL.', stale-while-revalidate=60',
            'ETag' => '"'.md5($xml).'"',
        ]);
        // quem já tem a mesma versão recebe só "304 não modificado", sem o corpo
        $response->isNotModified($request);

        return $response;
    }

    /**
     * Ícone do site: o que foi enviado em Configurações; se não houver (ou o arquivo sumiu), o padrão.
     * Entrega os bytes da imagem direto, sem redirecionar para outro endereço: assim o ícone vem sempre do mesmo
     * domínio da página que está aberta, mesmo que o "Endereço do site" ou o APP_URL estejam com outro domínio,
     * com/sem www ou http/https (era isso que fazia a aba mostrar o ícone errado ou nenhum).
     */
    public function favicon(): \Symfony\Component\HttpFoundation\Response
    {
        $icon = (string) setting('site.favicon');
        if ($icon !== '') {
            if (preg_match('#^https?://#i', $icon)) {
                return redirect()->away($icon, 302)->header('Cache-Control', 'public, max-age=300');
            }
            $file = public_path('uploads/'.ltrim($icon, '/'));
            if (is_file($file) && ! str_contains($icon, '..')) {
                $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
                    'png' => 'image/png',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif',
                    'svg' => 'image/svg+xml',
                    'ico' => 'image/x-icon',
                    default => 'application/octet-stream',
                };

                return response()->file($file, ['Content-Type' => $mime, 'Cache-Control' => 'public, max-age=3600']);
            }
        }

        // Sem ícone enviado: um PNG (o Chrome do celular e do tablet não mostra SVG na aba, só o globo cinza)
        if (is_file(public_path('favicon.png'))) {
            return response()->file(public_path('favicon.png'), ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=300']);
        }

        return response()->file(public_path('favicon.svg'), ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=300']);
    }

    public function manifest(): JsonResponse
    {
        $icon = (string) setting('site.favicon');
        $type = match (strtolower(pathinfo($icon, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return response()->json([
            'name' => setting('site.name'),
            'short_name' => mb_substr((string) setting('site.name'), 0, 12),
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => theme('colors.bg'),
            'theme_color' => theme('colors.header_bg'),
            'icons' => [['src' => route('favicon', [], false).'?v='.favicon_version(), 'sizes' => '512x512', 'type' => $type]],
        ], 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function xml(string $content): Response
    {
        return response($content, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=300']);
    }
}
