<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Support\HtmlSanitizer;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Lê uma página de matéria de qualquer portal e separa título, linha fina, texto, imagem, data e autor.
 *
 * Ordem de leitura: dados estruturados do Google (JSON-LD NewsArticle), etiquetas Open Graph e, para o
 * texto, o bloco da página com mais parágrafos (o mesmo princípio do "modo leitura" dos navegadores),
 * já sem menus, propagandas, "leia também", botões de compartilhar e comentários.
 */
final class ArticleExtractor
{
    public const USER_AGENT = 'Mozilla/5.0 (compatible; PortalDeNoticias-Importador/1.1; +https://www.linkedin.com/in/edton-braz-8b61732a0)';

    private const NOISE = '/(^|[\s_-])(share|sharing|social|compartilh|related|relacionad|newsletter|comment|coment|banner|publicidade|advert|ads?|anuncio|veja-tambem|leia-tambem|leia-mais|saiba-mais|mais-lidas|tags?|breadcrumb|author-box|sidebar|widget|menu|nav|footer|header|cookie|popup|modal|subscribe|assine|paywall|whatsapp|telegram|print|toolbar|rating|recommend)([\s_-]|$)/i';

    /**
     * @param  list<string>  $removeSelectors  seletores extras a remover (.classe, #id ou tag)
     * @return array{title: string, subtitle: ?string, body: string, image: ?string, published_at: ?string, modified_at: ?string, author: ?string, category: ?string, tags: list<string>, url: string, site_name: ?string}
     */
    public function fromUrl(string $url, array $removeSelectors = []): array
    {
        if (! preg_match('#^https?://#i', $url)) {
            throw new RuntimeException('Endereço inválido: '.$url);
        }
        $res = \App\Support\UrlGuard::http($url, 25)->withHeaders([
            'User-Agent' => self::USER_AGENT,
            'Accept' => 'text/html,application/xhtml+xml',
            'Accept-Language' => 'pt-BR,pt;q=0.9,en;q=0.5',
        ])->get($url);
        if (! $res->successful()) {
            throw new RuntimeException('A página respondeu com erro '.$res->status().'.');
        }
        $html = $res->body();
        if (strlen($html) > 8 * 1024 * 1024) {
            throw new RuntimeException('Página grande demais.');
        }

        return $this->fromHtml($html, (string) ($res->effectiveUri() ?? $url), $removeSelectors);
    }

    /** @param list<string> $removeSelectors */
    public function fromHtml(string $html, string $url, array $removeSelectors = []): array
    {
        $html = $this->toUtf8($html);
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);

        $ld = $this->jsonLd($xp);
        $meta = fn (string $name) => $this->meta($xp, $name);

        $canonical = $this->attr($xp, '//link[@rel="canonical"]', 'href') ?: $url;
        $title = $this->text($ld['headline'] ?? null) ?: $meta('og:title') ?: $meta('twitter:title') ?: trim((string) ($xp->query('//h1')->item(0)?->textContent ?? '')) ?: trim((string) ($xp->query('//title')->item(0)?->textContent ?? ''));
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));
        $siteName = $meta('og:site_name') ?: $this->text($ld['publisher']['name'] ?? null);
        if ($siteName && str_ends_with($title, ' - '.$siteName)) {
            $title = Str::beforeLast($title, ' - '.$siteName);
        } elseif ($siteName && str_ends_with($title, ' | '.$siteName)) {
            $title = Str::beforeLast($title, ' | '.$siteName);
        }

        $image = $this->image($ld['image'] ?? null) ?: $meta('og:image') ?: $meta('twitter:image') ?: $meta('twitter:image:src');
        $published = $this->text($ld['datePublished'] ?? null) ?: $meta('article:published_time') ?: $meta('og:published_time') ?: $this->attr($xp, '//time[@datetime]', 'datetime');
        $modified = $this->text($ld['dateModified'] ?? null) ?: $meta('article:modified_time') ?: $meta('og:updated_time');
        $author = $this->author($ld['author'] ?? null) ?: $meta('author') ?: $meta('article:author');
        if ($author && str_starts_with($author, 'http')) {
            $author = null;
        }
        $section = $this->text($ld['articleSection'] ?? null) ?: $meta('article:section');
        $tags = [];
        foreach ($xp->query('//meta[@property="article:tag"]') as $t) {
            $tags[] = trim((string) $t->getAttribute('content'));
        }
        if (! $tags && ! empty($ld['keywords'])) {
            $tags = is_array($ld['keywords']) ? $ld['keywords'] : explode(',', (string) $ld['keywords']);
        }

        $body = $this->body($doc, $xp, $canonical, $removeSelectors, $title, $image);
        if (mb_strlen(strip_tags($body)) < 250 && ! empty($ld['articleBody'])) {
            $paras = preg_split('/\n\s*\n|\r\n\r\n|(?<=[.!?])\s{2,}/u', (string) $ld['articleBody']) ?: [];
            $body = implode('', array_map(fn ($p) => '<p>'.e(trim($p)).'</p>', array_filter($paras, fn ($p) => trim($p) !== '')));
        }

        return [
            'title' => html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'subtitle' => ($d = $meta('og:description') ?: $meta('description') ?: $this->text($ld['description'] ?? null)) ? Str::limit(html_entity_decode($d, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 400, '') : null,
            'body' => $body,
            'image' => $image ? $this->absolute($image, $canonical) : null,
            'published_at' => $published ?: null,
            'modified_at' => $modified ?: null,
            'author' => $author ? Str::limit($author, 100, '') : null,
            'category' => $section ? Str::limit($section, 80, '') : null,
            'tags' => array_values(array_slice(array_filter(array_map(fn ($t) => Str::limit(trim((string) $t), 60, ''), $tags)), 0, 10)),
            'url' => $canonical,
            'site_name' => $siteName ?: null,
        ];
    }

    // ------------------------------------------------------------------ texto da matéria

    /** @param list<string> $removeSelectors */
    private function body(DOMDocument $doc, DOMXPath $xp, string $base, array $removeSelectors, string $title, ?string $cover): string
    {
        foreach (['//script', '//style', '//noscript', '//form', '//nav', '//aside', '//footer', '//header', '//button', '//svg', '//iframe[not(contains(@src,"youtube") or contains(@src,"youtu.be"))]', '//template', '//select', '//input'] as $q) {
            $this->remove($xp->query($q));
        }
        foreach ($removeSelectors as $sel) {
            if (($q = $this->selectorToXpath($sel)) !== null) {
                $this->remove($xp->query($q));
            }
        }

        // 1) contêineres conhecidos dos grandes portais e do WordPress
        $known = [
            '//*[@itemprop="articleBody"]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," entry-content ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," post-content ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," td-post-content ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," article-body ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," article__body ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," materia-conteudo ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," content-text ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," single-content ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," news-content ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," post-body ")]',
            '//*[contains(concat(" ",normalize-space(@class)," ")," story-body ")]',
        ];
        $best = null;
        foreach ($known as $q) {
            foreach ($xp->query($q) as $n) {
                if ($n instanceof DOMElement && $this->paragraphText($xp, $n) > 300) {
                    $best = $n;
                    break 2;
                }
            }
        }

        // 2) sem contêiner conhecido: o bloco com mais texto em parágrafos
        if ($best === null) {
            $scores = [];
            $nodes = [];
            foreach ($xp->query('//p') as $p) {
                $len = mb_strlen(trim($p->textContent));
                if ($len < 40) {
                    continue;
                }
                $links = 0;
                foreach ($xp->query('.//a', $p) as $a) {
                    $links += mb_strlen($a->textContent);
                }
                $score = $len * (1 - min(0.9, $links / max(1, $len)));
                $parent = $p->parentNode;
                $gp = $parent?->parentNode;
                foreach ([[$parent, 1.0], [$gp, 0.5]] as [$node, $w]) {
                    if ($node instanceof DOMElement) {
                        $id = spl_object_id($node);
                        $scores[$id] = ($scores[$id] ?? 0) + $score * $w;
                        $nodes[$id] = $node;
                    }
                }
            }
            if ($scores) {
                arsort($scores);
                $best = $nodes[array_key_first($scores)];
            }
        }
        if (! $best instanceof DOMElement) {
            return '';
        }

        // limpa ruído dentro do texto
        $drop = [];
        foreach ($xp->query('.//*', $best) as $el) {
            if (! $el instanceof DOMElement) {
                continue;
            }
            $sig = $el->getAttribute('class').' '.$el->getAttribute('id');
            if (trim($sig) !== '' && preg_match(self::NOISE, $sig) && ! in_array(strtolower($el->tagName), ['p', 'h2', 'h3', 'blockquote', 'figure', 'img'], true)) {
                $drop[] = $el;
            }
        }
        foreach ($drop as $el) {
            $el->parentNode?->removeChild($el);
        }
        // imagens com carregamento tardio e links relativos
        foreach ($xp->query('.//img', $best) as $img) {
            /** @var DOMElement $img */
            foreach (['data-src', 'data-lazy-src', 'data-original', 'data-srcset'] as $a) {
                if ($img->getAttribute($a) && (! $img->getAttribute('src') || str_starts_with($img->getAttribute('src'), 'data:'))) {
                    $img->setAttribute('src', trim(explode(' ', $img->getAttribute($a))[0]));
                }
            }
            $src = $img->getAttribute('src');
            if ($src === '' || str_starts_with($src, 'data:')) {
                $img->parentNode?->removeChild($img);

                continue;
            }
            $img->setAttribute('src', $this->absolute($src, $base));
            $img->removeAttribute('srcset');
        }
        foreach ($xp->query('.//a[@href]', $best) as $a) {
            /** @var DOMElement $a */
            $a->setAttribute('href', $this->absolute($a->getAttribute('href'), $base));
        }
        // tira o título repetido e a foto de capa repetida no começo do texto
        foreach ($xp->query('.//h1', $best) as $h) {
            if (trim($h->textContent) === trim($title)) {
                $h->parentNode?->removeChild($h);
            }
        }
        if ($cover) {
            $first = $xp->query('.//img', $best)->item(0);
            if ($first instanceof DOMElement && basename((string) parse_url($first->getAttribute('src'), PHP_URL_PATH)) === basename((string) parse_url($cover, PHP_URL_PATH))) {
                $fig = $first->parentNode instanceof DOMElement && in_array(strtolower($first->parentNode->tagName), ['figure', 'picture'], true) ? $first->parentNode : $first;
                $fig->parentNode?->removeChild($fig);
            }
        }

        $html = '';
        foreach ($best->childNodes as $child) {
            $html .= $doc->saveHTML($child);
        }
        $html = (string) preg_replace('#<(p|div|span)[^>]*>\s*(&nbsp;|\xc2\xa0)?\s*</\1>#u', '', $html);

        return trim(HtmlSanitizer::clean($html));
    }

    private function paragraphText(DOMXPath $xp, DOMNode $n): int
    {
        $t = 0;
        foreach ($xp->query('.//p', $n) as $p) {
            $t += mb_strlen(trim($p->textContent));
        }

        return $t;
    }

    /** @param \DOMNodeList<DOMNode>|false $list */
    private function remove($list): void
    {
        if (! $list) {
            return;
        }
        $items = [];
        foreach ($list as $n) {
            $items[] = $n;
        }
        foreach ($items as $n) {
            $n->parentNode?->removeChild($n);
        }
    }

    /** Converte seletores simples (.classe, #id, tag, tag.classe) em XPath. */
    public function selectorToXpath(string $sel): ?string
    {
        $sel = trim($sel);
        if (! preg_match('/^([a-z][a-z0-9]*)?([.#][A-Za-z0-9_-]+)?$/', $sel) || $sel === '') {
            return null;
        }
        preg_match('/^([a-z][a-z0-9]*)?(?:([.#])([A-Za-z0-9_-]+))?$/', $sel, $m);
        $tag = ($m[1] ?? '') !== '' ? $m[1] : '*';
        if (empty($m[2])) {
            return '//'.$tag;
        }

        return $m[2] === '#'
            ? '//'.$tag.'[@id="'.$m[3].'"]'
            : '//'.$tag.'[contains(concat(" ",normalize-space(@class)," ")," '.$m[3].' ")]';
    }

    // ------------------------------------------------------------------ metadados

    /** @return array<string, mixed> */
    private function jsonLd(DOMXPath $xp): array
    {
        foreach ($xp->query('//script[@type="application/ld+json"]') as $s) {
            $data = json_decode(trim($s->textContent), true);
            if (! is_array($data)) {
                continue;
            }
            $stack = isset($data['@graph']) ? (array) $data['@graph'] : (array_is_list($data) ? $data : [$data]);
            foreach ($stack as $item) {
                $type = (array) ($item['@type'] ?? []);
                if (array_intersect($type, ['NewsArticle', 'Article', 'BlogPosting', 'ReportageNewsArticle', 'AnalysisNewsArticle', 'LiveBlogPosting'])) {
                    return $item;
                }
            }
        }

        return [];
    }

    private function meta(DOMXPath $xp, string $name): string
    {
        $n = $xp->query('//meta[@property="'.$name.'" or @name="'.$name.'"]')->item(0);

        return $n instanceof DOMElement ? trim($n->getAttribute('content')) : '';
    }

    private function attr(DOMXPath $xp, string $q, string $attr): string
    {
        $n = $xp->query($q)->item(0);

        return $n instanceof DOMElement ? trim($n->getAttribute($attr)) : '';
    }

    private function text(mixed $v): string
    {
        if (is_array($v)) {
            $v = $v[0] ?? ($v['name'] ?? '');
        }

        return is_scalar($v) ? trim((string) $v) : '';
    }

    private function image(mixed $v): string
    {
        if (is_string($v)) {
            return $v;
        }
        if (is_array($v)) {
            if (isset($v['url'])) {
                return (string) $v['url'];
            }
            if (isset($v[0])) {
                return $this->image($v[0]);
            }
        }

        return '';
    }

    private function author(mixed $v): string
    {
        if (is_string($v)) {
            return trim($v);
        }
        if (is_array($v)) {
            if (isset($v['name'])) {
                return trim((string) $v['name']);
            }
            if (isset($v[0])) {
                return $this->author($v[0]);
            }
        }

        return '';
    }

    public function absolute(string $href, string $base): string
    {
        $href = trim(html_entity_decode($href));
        if ($href === '' || preg_match('#^(https?:|mailto:|tel:|\#)#i', $href)) {
            return $href;
        }
        $b = parse_url($base);
        $root = ($b['scheme'] ?? 'https').'://'.($b['host'] ?? '');
        if (str_starts_with($href, '//')) {
            return ($b['scheme'] ?? 'https').':'.$href;
        }
        if (str_starts_with($href, '/')) {
            return $root.$href;
        }
        $dir = rtrim(str_contains($b['path'] ?? '/', '/') ? substr($b['path'] ?? '/', 0, strrpos($b['path'] ?? '/', '/') + 1) : '/', '/');

        return $root.$dir.'/'.$href;
    }

    private function toUtf8(string $html): string
    {
        if (preg_match('/<meta[^>]+charset=["\']?([A-Za-z0-9_-]+)/i', substr($html, 0, 4000), $m)) {
            $cs = strtoupper($m[1]);
            if (! in_array($cs, ['UTF-8', 'UTF8'], true) && in_array($cs, array_map('strtoupper', mb_list_encodings()), true)) {
                return (string) mb_convert_encoding($html, 'UTF-8', $cs);
            }
        }

        return mb_check_encoding($html, 'UTF-8') ? $html : (string) mb_convert_encoding($html, 'UTF-8', 'ISO-8859-1');
    }
}
