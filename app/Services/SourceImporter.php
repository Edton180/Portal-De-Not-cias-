<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Models\ImportSource;
use App\Support\UrlGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

/**
 * Traz matérias de outros sites automaticamente (fontes automáticas) e em massa (lista de links).
 *
 * Fontes aceitas: feed RSS 2.0 / Atom, site em WordPress (pela API pública wp-json, já com o texto
 * completo e a imagem destacada) e mapa do site (sitemap.xml ou sitemap do Google Notícias).
 * Quando a fonte só entrega o resumo, a página de cada matéria é aberta e o texto completo é extraído.
 * A mesma matéria nunca entra duas vezes: o link de origem fica guardado e é conferido a cada leitura.
 */
final class SourceImporter
{
    public function __construct(private readonly Importer $importer, private readonly ArticleExtractor $extractor) {}

    /**
     * Lê a lista de matérias de uma fonte (sem gravar nada).
     *
     * @return list<array{title: string, link: string, published_at: ?string, image: ?string, body: ?string, category: ?string, tags: list<string>, author: ?string}>
     */
    public function items(ImportSource $source, int $limit = 30): array
    {
        return match ($source->type) {
            'wordpress' => $this->wordpress($source->url, $limit),
            'sitemap' => $this->sitemap($source->url, $limit),
            default => $this->feed($source->url, $limit),
        };
    }

    /**
     * Prévia para o botão "Testar fonte": as próximas matérias e se já foram trazidas.
     *
     * @return array{items: list<array<string, mixed>>, sample: ?array<string, mixed>, error: ?string}
     */
    public function test(ImportSource $source): array
    {
        try {
            $items = array_slice($this->filter($source, $this->items($source, 15)), 0, 8);
        } catch (Throwable $e) {
            return ['items' => [], 'sample' => null, 'error' => Str::limit($e->getMessage(), 250)];
        }
        $sample = null;
        foreach ($items as &$it) {
            $it['imported'] = Importer::alreadyImported($it['link']);
            $it['date_label'] = $it['published_at'] && ($ts = $this->ts($it['published_at'])) ? Carbon::createFromTimestamp($ts)->timezone(config('app.timezone'))->format('d/m/Y H:i') : '';
        }
        unset($it);
        if ($items) {
            try {
                $sample = $this->complete($source, $items[0]);
                $sample['chars'] = mb_strlen(strip_tags((string) $sample['body']));
            } catch (Throwable $e) {
                $sample = ['error' => Str::limit($e->getMessage(), 200)];
            }
        }

        return ['items' => $items, 'sample' => $sample, 'error' => null];
    }

    /** Executa a fonte: grava as matérias novas. @return array{created: int, skipped: int, pending: int, errors: list<string>} */
    public function run(ImportSource $source, ?int $max = null): array
    {
        sem_limite_de_tempo(0);
        $max ??= $source->max_per_run;
        $created = 0;
        $skipped = 0;
        $pending = 0;
        $errors = [];
        $this->importer->reset()->options($this->options($source));
        try {
            $items = $this->filter($source, $this->items($source, max(30, $max * 3)));
            // mais antigas primeiro, para a ordem do portal ficar igual à da fonte
            $new = array_values(array_filter($items, fn ($i) => ! Importer::alreadyImported($i['link'])));
            $pending = max(0, count($new) - $max);
            $new = array_reverse(array_slice($new, 0, $max));
            foreach ($new as $item) {
                try {
                    $data = $this->complete($source, $item);
                    if (mb_strlen(strip_tags((string) $data['body'])) < 80 && empty($data['image'])) {
                        $skipped++;
                        $errors[] = Str::limit($item['title'], 60).': sem texto aproveitável';

                        continue;
                    }
                    $post = $this->importer->item($data);
                    $post ? $created++ : $skipped++;
                } catch (Throwable $e) {
                    $skipped++;
                    $errors[] = Str::limit($item['title'], 60).': '.Str::limit($e->getMessage(), 120);
                }
            }
            $errors = array_merge($errors, $this->importer->report()['errors']);
            $status = $created ? "{$created} matéria(s) nova(s)" : 'nenhuma matéria nova';
            if ($errors) {
                $status .= ' · '.count($errors).' aviso(s): '.Str::limit($errors[0], 200);
            }
        } catch (Throwable $e) {
            $status = 'Erro: '.Str::limit($e->getMessage(), 300);
            $errors[] = $status;
        }
        $source->forceFill([
            'last_run_at' => now(),
            'last_status' => Str::limit($status, 490, ''),
            'last_count' => $created,
            'total_imported' => $source->total_imported + $created,
        ])->save();

        return ['created' => $created, 'skipped' => $skipped, 'pending' => $pending, 'errors' => $errors];
    }

    /**
     * Adicionador em massa: uma matéria por link.
     *
     * @param  list<string>  $urls
     * @param  array<string, mixed>  $options  category_id, user_id, status, download_images, credit_source, credit_name, keep_date, update_existing
     * @return list<array{url: string, ok: bool, message: string, post_id?: int}>
     */
    public function bulk(array $urls, array $options): array
    {
        sem_limite_de_tempo(0);
        $out = [];
        foreach ($urls as $url) {
            $row = $this->bulkOne((string) $url, $options);
            if ($row !== null) {
                $out[] = $row;
            }
        }

        return $out;
    }

    /**
     * Um link do adicionador em massa. Devolve null se o texto não for um endereço http(s).
     *
     * Quando o link já foi trazido antes, o resultado traz o post_id da matéria existente (para abrir),
     * e a matéria só é atualizada se "update_existing" estiver ligado.
     *
     * @param  array<string, mixed>  $options
     * @return array{url: string, ok: bool, message: string, post_id?: int, existing?: bool}|null
     */
    public function bulkOne(string $url, array $options): ?array
    {
        $url = trim($url);
        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }
        $existingId = Importer::existingPostId($url);
        if ($existingId && empty($options['update_existing'])) {
            return ['url' => $url, 'ok' => false, 'message' => 'já estava no portal', 'post_id' => $existingId, 'existing' => true];
        }
        try {
            $a = $this->extractor->fromUrl($url);
            $this->importer->reset()->options($options + ['source_name' => $options['credit_name'] ?? ($a['site_name'] ?? null)]);
            $post = $this->importer->item([
                'title' => $a['title'], 'subtitle' => $a['subtitle'], 'body' => $a['body'], 'image' => $a['image'],
                'published_at' => $a['published_at'], 'modified_at' => $a['modified_at'], 'author' => '',
                'category' => ! empty($options['category_id']) ? null : ($a['category'] ? [$a['category'], Str::slug($a['category'])] : null),
                'tags' => $a['tags'], 'source_url' => $url,
            ]);
            $err = $this->importer->report()['errors'][0] ?? 'não gravada';

            return $post
                ? ['url' => $url, 'ok' => true, 'message' => $a['title'], 'post_id' => $post->id]
                : ['url' => $url, 'ok' => false, 'message' => $err];
        } catch (Throwable $e) {
            return ['url' => $url, 'ok' => false, 'message' => Str::limit($e->getMessage(), 150)];
        }
    }

    /** Roda todas as fontes ativas cujo intervalo venceu (chamado pelo agendador). @return array<string, int> */
    public function runDue(): array
    {
        $done = [];
        foreach (ImportSource::where('is_active', true)->orderBy('last_run_at')->get() as $source) {
            if ($source->isDue()) {
                $done[$source->name] = $this->run($source)['created'];
            }
        }

        return $done;
    }

    // ------------------------------------------------------------------ internos

    /** @return array<string, mixed> */
    private function options(ImportSource $source): array
    {
        return [
            'category_id' => $source->category_id,
            'user_id' => $source->user_id,
            'status' => $source->status,
            'download_images' => $source->download_images,
            'credit_source' => $source->credit_source,
            'source_name' => $source->credit_name ?: $source->name,
            'keep_date' => $source->keep_date,
            'import_source_id' => $source->id,
            'update_existing' => false,
            'show_updated' => false,
        ];
    }

    /** Completa o item (texto inteiro, imagem, data) abrindo a página quando preciso. @param array<string, mixed> $item @return array<string, mixed> */
    private function complete(ImportSource $source, array $item): array
    {
        $body = (string) ($item['body'] ?? '');
        $image = $item['image'] ?? null;
        $published = $item['published_at'] ?? null;
        $title = $item['title'];
        $subtitle = null;
        $tags = $item['tags'] ?? [];
        $needPage = $source->type === 'sitemap' || ($source->full_text && mb_strlen(strip_tags($body)) < 600) || ! $image;
        if ($needPage && $item['link'] !== '') {
            try {
                $a = $this->extractor->fromUrl($item['link'], array_filter(array_map('trim', explode(',', (string) $source->remove_selectors))));
                if (mb_strlen(strip_tags($a['body'])) > mb_strlen(strip_tags($body))) {
                    $body = $a['body'];
                }
                $image = $image ?: $a['image'];
                $published = $published ?: $a['published_at'];
                $title = $title ?: $a['title'];
                $subtitle = $a['subtitle'];
                $tags = $tags ?: $a['tags'];
            } catch (Throwable $e) {
                if (trim(strip_tags($body)) === '') {
                    throw $e;
                }
            }
        }

        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'body' => $body,
            'image' => $image,
            'published_at' => $published,
            'category' => $source->category_id || empty($item['category']) ? null : [(string) $item['category'], Str::slug((string) $item['category'])],
            'tags' => $tags,
            'author' => '',
            'source_url' => $item['link'],
        ];
    }

    /** @param list<array<string, mixed>> $items @return list<array<string, mixed>> */
    private function filter(ImportSource $source, array $items): array
    {
        $inc = ImportSource::words($source->include_words);
        $exc = ImportSource::words($source->exclude_words);

        return array_values(array_filter($items, function ($i) use ($inc, $exc) {
            $hay = mb_strtolower($i['title'].' '.strip_tags((string) ($i['body'] ?? '')).' '.($i['category'] ?? ''));
            if ($inc && ! collect($inc)->contains(fn ($w) => str_contains($hay, $w))) {
                return false;
            }

            return ! collect($exc)->contains(fn ($w) => str_contains($hay, $w));
        }));
    }

    private function get(string $url): string
    {
        $res = UrlGuard::http($url, 25)->withHeaders(['User-Agent' => ArticleExtractor::USER_AGENT, 'Accept' => '*/*'])->get($url);
        if (! $res->successful()) {
            throw new RuntimeException('O endereço respondeu com erro '.$res->status().'.');
        }

        return $res->body();
    }

    private function xml(string $body): SimpleXMLElement
    {
        $body = (string) preg_replace('/^\xEF\xBB\xBF/', '', ltrim($body));
        $xml = @simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if ($xml === false) {
            throw new RuntimeException('O endereço não devolveu um XML válido (confira se é um feed ou sitemap).');
        }

        return $xml;
    }

    /** RSS 2.0 e Atom. */
    private function feed(string $url, int $limit): array
    {
        $xml = $this->xml($this->get($url));
        $out = [];
        if (isset($xml->channel)) {
            foreach ($xml->channel->item as $item) {
                $media = $item->children('http://search.yahoo.com/mrss/');
                $image = null;
                if (isset($media->content)) {
                    $image = (string) $media->content->attributes()->url;
                } elseif (isset($media->thumbnail)) {
                    $image = (string) $media->thumbnail->attributes()->url;
                } elseif (isset($item->enclosure) && str_starts_with((string) $item->enclosure['type'], 'image')) {
                    $image = (string) $item->enclosure['url'];
                }
                $content = (string) $item->children('http://purl.org/rss/1.0/modules/content/')->encoded ?: (string) $item->description;
                if (! $image && preg_match('/<img[^>]+src=["\']([^"\']+)/i', $content, $m)) {
                    $image = $m[1];
                }
                $tags = [];
                foreach ($item->category as $c) {
                    $tags[] = (string) $c;
                }
                $out[] = [
                    'title' => html_entity_decode(trim((string) $item->title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'link' => trim((string) $item->link) ?: trim((string) $item->guid),
                    'published_at' => (string) $item->pubDate ?: ((string) $item->children('http://purl.org/dc/elements/1.1/')->date ?: null),
                    'image' => $image ?: null,
                    'body' => $content,
                    'category' => $tags[0] ?? null,
                    'tags' => array_slice($tags, 1, 8),
                    'author' => (string) $item->children('http://purl.org/dc/elements/1.1/')->creator ?: null,
                ];
                if (count($out) >= $limit) {
                    break;
                }
            }
        } elseif ($xml->getName() === 'feed') {
            $xml->registerXPathNamespace('a', 'http://www.w3.org/2005/Atom');
            foreach ($xml->entry as $e) {
                $link = '';
                foreach ($e->link as $l) {
                    if ((string) $l['rel'] === '' || (string) $l['rel'] === 'alternate') {
                        $link = (string) $l['href'];
                        break;
                    }
                }
                $media = $e->children('http://search.yahoo.com/mrss/');
                $out[] = [
                    'title' => html_entity_decode(trim((string) $e->title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'link' => $link,
                    'published_at' => (string) $e->published ?: ((string) $e->updated ?: null),
                    'image' => isset($media->thumbnail) ? (string) $media->thumbnail->attributes()->url : null,
                    'body' => (string) $e->content ?: (string) $e->summary,
                    'category' => isset($e->category) ? (string) $e->category['term'] : null,
                    'tags' => [],
                    'author' => isset($e->author) ? (string) $e->author->name : null,
                ];
                if (count($out) >= $limit) {
                    break;
                }
            }
        } else {
            throw new RuntimeException('O endereço não é um feed RSS ou Atom.');
        }

        return array_values(array_filter($out, fn ($i) => $i['title'] !== '' && $i['link'] !== ''));
    }

    /** Site em WordPress: /wp-json/wp/v2/posts traz texto completo, imagem e editorias. */
    private function wordpress(string $url, int $limit): array
    {
        $base = rtrim((string) preg_replace('#/(wp-json.*|feed/?)$#', '', $url), '/');
        $api = $base.'/wp-json/wp/v2/posts?_embed=1&per_page='.min(50, max(1, $limit));
        $json = json_decode($this->get($api), true);
        if (! is_array($json) || ! array_is_list($json)) {
            throw new RuntimeException('A API do WordPress não respondeu em '.$base.'/wp-json (o site pode ter bloqueado). Use o tipo "Feed RSS" com '.$base.'/feed.');
        }
        $out = [];
        foreach ($json as $p) {
            $emb = $p['_embedded'] ?? [];
            $terms = $emb['wp:term'] ?? [];
            $cats = array_map(fn ($t) => html_entity_decode((string) ($t['name'] ?? '')), (array) ($terms[0] ?? []));
            $tags = array_map(fn ($t) => html_entity_decode((string) ($t['name'] ?? '')), (array) ($terms[1] ?? []));
            $out[] = [
                'title' => html_entity_decode(strip_tags((string) ($p['title']['rendered'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'link' => (string) ($p['link'] ?? ''),
                'published_at' => (string) ($p['date'] ?? '') ?: null,
                'image' => $emb['wp:featuredmedia'][0]['source_url'] ?? null,
                'body' => (string) ($p['content']['rendered'] ?? ''),
                'category' => $cats[0] ?? null,
                'tags' => array_slice($tags, 0, 8),
                'author' => $emb['author'][0]['name'] ?? null,
            ];
        }

        return array_values(array_filter($out, fn ($i) => $i['title'] !== '' && $i['link'] !== ''));
    }

    /** sitemap.xml, índice de sitemaps ou sitemap do Google Notícias: os links mais recentes. */
    private function sitemap(string $url, int $limit, int $depth = 0): array
    {
        $xml = $this->xml($this->get($url));
        if ($xml->getName() === 'sitemapindex') {
            if ($depth > 1) {
                return [];
            }
            $children = [];
            foreach ($xml->sitemap as $s) {
                $children[] = ['loc' => trim((string) $s->loc), 'mod' => (string) $s->lastmod];
            }
            // prefere o sitemap de notícias; senão, o atualizado por último
            usort($children, fn ($a, $b) => [str_contains($b['loc'], 'news') ? 1 : 0, $b['mod']] <=> [str_contains($a['loc'], 'news') ? 1 : 0, $a['mod']]);
            foreach (array_slice($children, 0, 2) as $c) {
                $items = $this->sitemap($c['loc'], $limit, $depth + 1);
                if ($items) {
                    return $items;
                }
            }

            return [];
        }
        $out = [];
        foreach ($xml->url as $u) {
            $news = $u->children('http://www.google.com/schemas/sitemap-news/0.9');
            $img = $u->children('http://www.google.com/schemas/sitemap-image/1.1');
            $title = isset($news->news) ? trim((string) $news->news->title) : '';
            $date = isset($news->news) ? (string) $news->news->publication_date : (string) $u->lastmod;
            $out[] = [
                'title' => $title !== '' ? html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $this->titleFromUrl((string) $u->loc),
                'link' => trim((string) $u->loc),
                'published_at' => $date ?: null,
                'image' => isset($img->image) ? (string) $img->image->loc : null,
                'body' => null,
                'category' => null,
                'tags' => [],
                'author' => null,
            ];
        }
        usort($out, fn ($a, $b) => $this->ts($b['published_at']) <=> $this->ts($a['published_at']));

        return array_slice(array_values(array_filter($out, fn ($i) => $i['link'] !== '' && ! preg_match('#/(tag|categoria|category|author|autor|page)/#i', $i['link']))), 0, $limit);
    }

    private function ts(?string $d): int
    {
        try {
            return $d ? Carbon::parse($d)->getTimestamp() : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    private function titleFromUrl(string $url): string
    {
        $slug = basename(rtrim((string) parse_url($url, PHP_URL_PATH), '/'));
        $slug = (string) preg_replace('/\.(html?|php|ghtml)$/', '', $slug);

        return Str::ucfirst(str_replace('-', ' ', $slug));
    }
}
