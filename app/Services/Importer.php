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
use App\Enums\Role;
use App\Http\Controllers\Admin\CategoryController;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\Embed;
use App\Support\HtmlSanitizer;
use App\Support\UrlGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

/**
 * Importa matérias de outro site mantendo as datas originais de publicação, para quem está migrando
 * o arquivo de notícias: exportação do WordPress (WXR/XML), planilha CSV ou feed RSS.
 *
 * Opções: editoria padrão, autor, baixar as imagens para o portal (ou manter o link de origem),
 * atualizar matérias já importadas (mesmo endereço) e mostrar ou não "Atualizado em".
 */
final class Importer
{
    /** @var array{created: int, updated: int, skipped: int, images: int, errors: list<string>} */
    private array $report = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'images' => 0, 'errors' => []];

    /** @param array{category_id?: int|null, user_id?: int|null, download_images?: bool, update_existing?: bool, show_updated?: bool, status?: string} $options */
    public function __construct(private readonly MediaService $media, private array $options = []) {}

    public function options(array $options): self
    {
        $this->options = $options;

        return $this;
    }

    /** @return array{created: int, updated: int, skipped: int, images: int, errors: list<string>} */
    public function wordpress(string $path): array
    {
        $xml = @simplexml_load_file($path, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_PARSEHUGE);
        if ($xml === false) {
            $this->report['errors'][] = 'O arquivo não é um XML válido de exportação do WordPress.';

            return $this->report;
        }
        $ns = $xml->getNamespaces(true);
        $wpNs = $ns['wp'] ?? 'http://wordpress.org/export/1.2/';
        $contentNs = $ns['content'] ?? 'http://purl.org/rss/1.0/modules/content/';
        $excerptNs = $ns['excerpt'] ?? 'http://wordpress.org/export/1.2/excerpt/';
        $dcNs = $ns['dc'] ?? 'http://purl.org/dc/elements/1.1/';

        // anexos (para achar a imagem destacada de cada post)
        $attachments = [];
        foreach ($xml->channel->item as $item) {
            $wp = $item->children($wpNs);
            if ((string) $wp->post_type === 'attachment') {
                $attachments[(string) $wp->post_id] = (string) $wp->attachment_url;
            }
        }

        foreach ($xml->channel->item as $item) {
            $wp = $item->children($wpNs);
            if ((string) $wp->post_type !== 'post' || ! in_array((string) $wp->status, ['publish', 'draft', 'future', 'private'], true)) {
                continue;
            }
            $categories = [];
            $tags = [];
            foreach ($item->category as $c) {
                $domain = (string) $c['domain'];
                if ($domain === 'category') {
                    $categories[] = [(string) $c, (string) $c['nicename']];
                } elseif ($domain === 'post_tag') {
                    $tags[] = (string) $c;
                }
            }
            $thumb = null;
            foreach ($wp->postmeta as $meta) {
                if ((string) $meta->meta_key === '_thumbnail_id') {
                    $thumb = $attachments[(string) $meta->meta_value] ?? null;
                }
            }
            $this->save([
                'title' => html_entity_decode((string) $item->title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'slug' => urldecode((string) $wp->post_name),
                'body' => $this->wpautop((string) $item->children($contentNs)->encoded),
                'excerpt' => trim(strip_tags((string) $item->children($excerptNs)->encoded)) ?: null,
                'published_at' => (string) $wp->post_date,
                'modified_at' => (string) $wp->post_modified,
                'category' => $categories[0] ?? null,
                'tags' => $tags,
                'image' => $thumb,
                'author' => (string) $item->children($dcNs)->creator,
                'draft' => (string) $wp->status !== 'publish' && (string) $wp->status !== 'future',
                'scheduled' => (string) $wp->status === 'future',
            ]);
        }

        return $this->report;
    }

    /**
     * Colunas aceitas (com ou sem acento): titulo, subtitulo, chapeu, texto, resumo, editoria, tags,
     * data_publicacao, data_atualizacao, imagem, credito_imagem, autor, endereco (slug), video.
     *
     * @return array{created: int, updated: int, skipped: int, images: int, errors: list<string>}
     */
    public function csv(string $path): array
    {
        $fh = fopen($path, 'r');
        if ($fh === false) {
            $this->report['errors'][] = 'Não foi possível abrir a planilha.';

            return $this->report;
        }
        $first = (string) fgets($fh);
        $first = (string) preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $head = array_map(fn ($h) => Str::slug(trim($h), '_'), str_getcsv($first, $delim, '"', ''));
        $line = 1;
        while (($row = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
            $line++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $r = [];
            foreach ($head as $i => $h) {
                $r[$h] = trim((string) ($row[$i] ?? ''));
            }
            if (($r['titulo'] ?? '') === '') {
                $this->report['errors'][] = "Linha {$line}: sem título.";
                $this->report['skipped']++;

                continue;
            }
            $body = $r['texto'] ?? '';
            $this->save([
                'title' => $r['titulo'],
                'subtitle' => $r['subtitulo'] ?? null,
                'kicker' => $r['chapeu'] ?? null,
                'slug' => $r['endereco'] ?? ($r['slug'] ?? ''),
                'body' => str_contains($body, '<') ? $body : $this->wpautop($body),
                'excerpt' => $r['resumo'] ?? null,
                'published_at' => $r['data_publicacao'] ?? ($r['data'] ?? ''),
                'modified_at' => $r['data_atualizacao'] ?? '',
                'category' => ($r['editoria'] ?? '') !== '' ? [$r['editoria'], Str::slug($r['editoria'])] : null,
                'tags' => array_filter(array_map('trim', explode(',', $r['tags'] ?? ''))),
                'image' => $r['imagem'] ?? null,
                'image_credit' => $r['credito_imagem'] ?? null,
                'author' => $r['autor'] ?? '',
                'video' => $r['video'] ?? null,
            ]);
        }
        fclose($fh);

        return $this->report;
    }

    /** @return array{created: int, updated: int, skipped: int, images: int, errors: list<string>} */
    public function rss(string $url): array
    {
        try {
            $body = UrlGuard::http($url)->withHeaders(['User-Agent' => 'PortalDeNoticias-Importador/1.0'])->get($url)->throw()->body();
            $xml = @simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } catch (Throwable $e) {
            $this->report['errors'][] = 'Não foi possível ler o feed: '.Str::limit($e->getMessage(), 150);

            return $this->report;
        }
        if (! $xml || ! isset($xml->channel)) {
            $this->report['errors'][] = 'O endereço não é um feed RSS.';

            return $this->report;
        }
        $contentNs = 'http://purl.org/rss/1.0/modules/content/';
        foreach ($xml->channel->item as $item) {
            $media = $item->children('http://search.yahoo.com/mrss/');
            $image = isset($media->content) ? (string) $media->content->attributes()->url : (isset($item->enclosure) ? (string) $item->enclosure['url'] : null);
            $content = (string) $item->children($contentNs)->encoded ?: (string) $item->description;
            $this->save([
                'title' => html_entity_decode((string) $item->title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'slug' => basename((string) parse_url((string) $item->link, PHP_URL_PATH)),
                'body' => str_contains($content, '<') ? $content : $this->wpautop($content),
                'published_at' => (string) $item->pubDate,
                'category' => isset($item->category) ? [(string) $item->category, Str::slug((string) $item->category)] : null,
                'image' => $image,
                'author' => (string) $item->children('http://purl.org/dc/elements/1.1/')->creator,
                'old_link' => (string) $item->link,
            ]);
        }

        return $this->report;
    }

    /**
     * Grava uma matéria vinda de uma fonte automática ou do adicionador em massa.
     * Chaves aceitas: title, subtitle, kicker, body, excerpt, published_at, modified_at, category [nome, slug],
     * tags, image, image_credit, author, video, source_url.
     *
     * @param  array<string, mixed>  $d
     */
    public function item(array $d): ?Post
    {
        return $this->save($d);
    }

    /** @return array{created: int, updated: int, skipped: int, images: int, errors: list<string>} */
    public function report(): array
    {
        return $this->report;
    }

    public function reset(): self
    {
        $this->report = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'images' => 0, 'errors' => []];

        return $this;
    }

    /** Já existe matéria com este link de origem? */
    public static function alreadyImported(string $sourceUrl): bool
    {
        return $sourceUrl !== '' && Post::withTrashed()->where('source_url', self::normalizeUrl($sourceUrl))->exists();
    }

    /** Matéria já trazida por este link (inclusive na lixeira), para abrir a existente. */
    public static function existingPostId(string $sourceUrl): ?int
    {
        if ($sourceUrl === '') {
            return null;
        }
        $id = Post::withTrashed()->where('source_url', self::normalizeUrl($sourceUrl))->value('id');

        return $id ? (int) $id : null;
    }

    public static function normalizeUrl(string $url): string
    {
        $url = trim($url);
        // tira parâmetros de rastreamento (utm_*, fbclid...) para não duplicar a mesma matéria
        $parts = parse_url($url);
        if (! $parts || empty($parts['host'])) {
            return Str::limit($url, 1000, '');
        }
        parse_str($parts['query'] ?? '', $q);
        $q = array_filter($q, fn ($k) => ! preg_match('/^(utm_|fbclid|gclid|amp$|mc_)/i', (string) $k), ARRAY_FILTER_USE_KEY);
        $clean = ($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '').($parts['path'] ?? '/').($q ? '?'.http_build_query($q) : '');

        return Str::limit($clean, 1000, '');
    }

    /** @param array<string, mixed> $d */
    private function save(array $d): ?Post
    {
        try {
            $title = Str::limit(trim(html_entity_decode((string) $d['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8')), 220, '');
            if ($title === '') {
                $this->report['skipped']++;

                return null;
            }
            $sourceUrl = ! empty($d['source_url']) ? self::normalizeUrl((string) $d['source_url']) : '';
            $slug = Str::slug(Str::limit((string) (($d['slug'] ?? '') ?: $title), 190, '')) ?: Str::slug($title);
            if ($sourceUrl !== '') {
                // fontes automáticas: a mesma matéria é reconhecida pelo link de origem
                $existing = Post::withTrashed()->where('source_url', $sourceUrl)->first();
                if (! $existing && Post::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = Str::limit($slug, 180, '').'-'.Str::lower(Str::random(4));
                }
            } else {
                $existing = Post::withTrashed()->where('slug', $slug)->first();
            }
            if ($existing && ! ($this->options['update_existing'] ?? false)) {
                $this->report['skipped']++;

                return null;
            }
            $post = $existing ?? new Post(['slug' => $slug]);

            $published = ($this->options['keep_date'] ?? true) ? ($this->date($d['published_at'] ?? null) ?? now()) : now();
            if ($published->isFuture() && empty($d['scheduled']) && ($this->options['status'] ?? 'published') === 'published' && empty($d['draft'])) {
                $published = now();
            }
            $modified = $this->date($d['modified_at'] ?? null);
            $body = HtmlSanitizer::clean((string) $d['body']);

            $post->fill([
                'type' => ! empty($d['video']) ? 'video' : 'news',
                'status' => ! empty($d['draft']) ? PostStatus::Draft : PostStatus::from($this->options['status'] ?? 'published'),
                'title' => $title,
                'subtitle' => ! empty($d['subtitle']) ? Str::limit((string) $d['subtitle'], 400, '') : null,
                'kicker' => ! empty($d['kicker']) ? Str::limit((string) $d['kicker'], 60, '') : null,
                'body' => $body,
                'excerpt' => ! empty($d['excerpt']) ? Str::limit((string) $d['excerpt'], 600, '') : null,
                'category_id' => $this->category($d['category'] ?? null),
                'user_id' => $this->author((string) ($d['author'] ?? '')),
                'published_at' => $published,
                'modified_at' => $modified && $modified->gt($published) ? $modified : null,
                'show_updated' => (bool) ($this->options['show_updated'] ?? false),
                'video_url' => ! empty($d['video']) && Embed::supports((string) $d['video']) ? (string) $d['video'] : null,
                'cover_credit' => $d['image_credit'] ?? null,
                'reading_time' => Post::readingTime($body),
                'source_name' => $sourceUrl !== '' && ($this->options['credit_source'] ?? true) ? Str::limit((string) ($this->options['source_name'] ?? '') ?: (string) parse_url($sourceUrl, PHP_URL_HOST), 150, '') : $post->source_name,
                'source_url' => $sourceUrl !== '' ? $sourceUrl : $post->source_url,
                'import_source_id' => $this->options['import_source_id'] ?? $post->import_source_id,
            ]);
            if (! empty($d['image_local']) && is_file((string) $d['image_local'])) {
                // foto da pasta do site antigo no próprio servidor (só usado pelos importadores de backup)
                try {
                    $post->cover_path = $this->media->store(new UploadedFile((string) $d['image_local'], basename((string) $d['image_local']), null, null, true), auth()->user(), $title)->path;
                    $this->report['images']++;
                } catch (Throwable) {
                }
            } elseif (! empty($d['image']) && preg_match('#^https?://#i', (string) $d['image'])) {
                $cover = $this->image((string) $d['image'], $title);
                $post->cover_path = $cover !== null && strlen($cover) <= 255 ? $cover : $post->cover_path;
            }
            // mantém as datas originais em created_at/updated_at também
            $post->created_at = $post->created_at ?? $published;
            $post->timestamps = false;
            $post->updated_at = $modified ?? $published;
            $post->save();
            $post->tags()->sync(Tag::idsFromString(implode(',', (array) ($d['tags'] ?? []))));

            $existing ? $this->report['updated']++ : $this->report['created']++;

            return $post;
        } catch (Throwable $e) {
            $this->report['errors'][] = Str::limit((string) ($d['title'] ?? '?'), 60).': '.Str::limit($e->getMessage(), 150);
            $this->report['skipped']++;

            return null;
        }
    }

    private function date(?string $value): ?Carbon
    {
        $value = trim((string) $value);
        if ($value === '' || str_starts_with($value, '0000')) {
            return null;
        }
        try {
            // aceita 2024-05-31 14:00, 31/05/2024 14:00 e datas do RSS
            if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})(?:\s+(\d{1,2}):(\d{2}))?#', $value, $m)) {
                return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1], (int) ($m[4] ?? 0), (int) ($m[5] ?? 0), 0, config('app.timezone'));
            }

            return Carbon::parse($value, config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }

    /** @param array{0: string, 1: string}|null $cat */
    private function category(?array $cat): int
    {
        if ($cat && trim($cat[0]) !== '' && Str::lower($cat[0]) !== 'uncategorized' && Str::lower($cat[0]) !== 'sem categoria') {
            $slug = Str::slug($cat[1] ?: $cat[0]);
            if (in_array($slug, CategoryController::RESERVED, true)) {
                $slug .= '-noticias';
            }
            $found = Category::firstOrCreate(['slug' => $slug], ['name' => Str::limit(html_entity_decode($cat[0]), 80, ''), 'position' => (int) Category::max('position') + 1]);

            return $found->id;
        }

        return (int) ($this->options['category_id'] ?? Category::orderBy('position')->value('id'));
    }

    private function author(string $name): ?int
    {
        if (! empty($this->options['user_id'])) {
            return (int) $this->options['user_id'];
        }
        $name = trim($name);
        if ($name !== '') {
            $u = User::where('name', $name)->orWhere('slug', Str::slug($name))->first();
            if ($u) {
                return $u->id;
            }
            if ($this->options['create_authors'] ?? false) {
                return self::createReporter($name)->id;
            }
        }

        return auth()->id() ?? User::orderBy('id')->value('id');
    }

    /**
     * Assinatura do site antigo que não existe aqui vira um usuário Repórter (e-mail provisório:
     * o administrador cadastra o verdadeiro em Usuários e acessos para a pessoa poder entrar).
     */
    public static function createReporter(string $name): User
    {
        $name = Str::limit(trim($name), 100, '');
        $base = Str::slug($name) ?: 'reporter';
        $slug = $base;
        $i = 2;
        while (User::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }
        $user = new User([
            'name' => $name,
            'slug' => $slug,
            'email' => $slug.'@reporter.sem-email.invalid',
            'role' => Role::Reporter,
            'job_title' => 'Repórter',
            'is_active' => true,
        ]);
        $user->password = Str::random(40);
        $user->save();

        return $user;
    }

    /** Baixa a imagem para o portal (opção marcada) ou mantém o link de origem. */
    private function image(string $url, string $title): ?string
    {
        if (! ($this->options['download_images'] ?? false)) {
            return $url;
        }
        try {
            $res = UrlGuard::http($url)->withHeaders(['User-Agent' => 'PortalDeNoticias-Importador/1.0'])->get($url);
            if (! $res->successful() || strlen($res->body()) > 15 * 1024 * 1024) {
                return $url;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'imp');
            file_put_contents($tmp, $res->body());
            $name = basename((string) parse_url($url, PHP_URL_PATH)) ?: Str::slug($title).'.jpg';
            $media = $this->media->store(new UploadedFile($tmp, $name, null, null, true), auth()->user(), $title);
            @unlink($tmp);
            $this->report['images']++;

            return $media->path;
        } catch (Throwable) {
            return $url;
        }
    }

    /** Transforma quebras de linha do WordPress/texto puro em parágrafos. */
    private function wpautop(string $text): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            return '';
        }
        // remove shortcodes do WordPress ([caption], [gallery]...) mantendo o conteúdo
        $text = (string) preg_replace('/\[\/?[a-z_\-]+[^\]]*\]/i', '', $text);
        if (preg_match('#<(p|h2|h3|ul|ol|blockquote|figure)\b#i', $text)) {
            return $text;
        }
        $parts = preg_split('/\n\s*\n/', $text) ?: [];

        return implode('', array_map(fn ($p) => '<p>'.nl2br(trim($p)).'</p>', $parts));
    }
}
