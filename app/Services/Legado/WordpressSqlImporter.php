<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services\Legado;

use App\Services\Importer;

/**
 * Importa matérias de um backup .sql do banco do WordPress (wp_posts, wp_terms, wp_postmeta...),
 * com qualquer prefixo de tabela. As fotos de capa vêm do endereço original (wp-content/uploads)
 * ou da pasta do site antigo no mesmo servidor.
 */
class WordpressSqlImporter
{
    /** @var array{attachments: array<int, string>, thumbs: array<int, int>, terms: array<int, array{0: string, 1: string, 2: string}>, rel: array<int, list<int>>, users: array<int, string>}|null */
    private ?array $maps = null;

    public function __construct(private readonly SqlDumpReader $sql, private readonly string $prefix, private readonly Importer $importer, private readonly ?string $folder = null) {}

    private PastaAntiga|false|null $pasta = false;

    /** @var list<string> fotos tiradas do .zip, apagadas no fim */
    private array $temps = [];

    public function __destruct()
    {
        foreach ($this->temps as $f) {
            @unlink($f);
        }
    }

    /** Prefixo das tabelas (wp_, wpx_...) encontrado no arquivo, ou null se não for WordPress. */
    public static function detectPrefix(array $tables): ?string
    {
        foreach ($tables as $t) {
            if (preg_match('/^(.*)posts$/', $t, $m) && in_array($m[1].'postmeta', $tables, true) && in_array($m[1].'terms', $tables, true)) {
                return $m[1];
            }
        }

        return null;
    }

    /**
     * Lê anexos, imagens destacadas, editorias, tags e autores uma vez (o resultado vai para um arquivo,
     * para as etapas seguintes não lerem tudo de novo).
     *
     * @return array<string, mixed>
     */
    public function buildMaps(): array
    {
        $p = $this->prefix;
        $attachments = [];
        foreach ($this->sql->rows($p.'posts') as $r) {
            if (($r['post_type'] ?? '') === 'attachment') {
                $attachments[(int) $r['ID']] = (string) $r['guid'];
            }
        }
        $thumbs = [];
        $files = [];
        foreach ($this->sql->rows($p.'postmeta') as $r) {
            if ($r['meta_key'] === '_thumbnail_id') {
                $thumbs[(int) $r['post_id']] = (int) $r['meta_value'];
            } elseif ($r['meta_key'] === '_wp_attached_file') {
                $files[(int) $r['post_id']] = (string) $r['meta_value'];
            }
        }
        $names = [];
        foreach ($this->sql->rows($p.'terms') as $r) {
            $names[(int) $r['term_id']] = [(string) $r['name'], (string) $r['slug']];
        }
        $terms = [];
        foreach ($this->sql->rows($p.'term_taxonomy') as $r) {
            $id = (int) $r['term_id'];
            if (isset($names[$id]) && in_array($r['taxonomy'], ['category', 'post_tag'], true)) {
                $terms[(int) $r['term_taxonomy_id']] = [$names[$id][0], $names[$id][1], (string) $r['taxonomy']];
            }
        }
        $rel = [];
        foreach ($this->sql->rows($p.'term_relationships') as $r) {
            if (isset($terms[(int) $r['term_taxonomy_id']])) {
                $rel[(int) $r['object_id']][] = (int) $r['term_taxonomy_id'];
            }
        }
        $users = [];
        foreach ($this->sql->rows($p.'users') as $r) {
            $users[(int) $r['ID']] = (string) ($r['display_name'] ?: $r['user_login']);
        }

        return $this->maps = ['attachments' => $attachments, 'files' => $files, 'thumbs' => $thumbs, 'terms' => $terms, 'rel' => $rel, 'users' => $users];
    }

    /** @param array<string, mixed> $maps */
    public function useMaps(array $maps): self
    {
        $this->maps = $maps;

        return $this;
    }

    public function count(): int
    {
        $n = 0;
        foreach ($this->sql->rows($this->prefix.'posts') as $r) {
            if ($this->isPost($r)) {
                $n++;
            }
        }

        return $n;
    }

    /**
     * Importa até $limit matérias com ID maior que $afterId.
     *
     * @return array{last_id: int, processed: int, finished: bool}
     */
    public function step(int $afterId, int $limit): array
    {
        $maps = $this->maps ?? $this->buildMaps();
        $last = $afterId;
        $done = 0;
        foreach ($this->sql->rows($this->prefix.'posts') as $r) {
            $id = (int) $r['ID'];
            if ($id <= $afterId || ! $this->isPost($r)) {
                continue;
            }
            if ($done >= $limit) {
                return ['last_id' => $last, 'processed' => $done, 'finished' => false];
            }
            $cats = [];
            $tags = [];
            foreach ($maps['rel'][$id] ?? [] as $tt) {
                [$name, $slug, $tax] = $maps['terms'][$tt];
                $tax === 'category' ? $cats[] = [$name, $slug] : $tags[] = $name;
            }
            $thumb = isset($maps['thumbs'][$id]) ? $this->imageUrl((int) $maps['thumbs'][$id], $maps) : null;
            $local = $thumb !== null && str_starts_with($thumb, 'file://') ? substr($thumb, 7) : null;
            $this->importer->item([
                'title' => html_entity_decode((string) $r['post_title'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'slug' => urldecode((string) $r['post_name']),
                'body' => $this->paragraphs((string) $r['post_content']),
                'excerpt' => trim(strip_tags((string) $r['post_excerpt'])) ?: null,
                'published_at' => (string) $r['post_date'],
                'modified_at' => (string) $r['post_modified'],
                'category' => $cats[0] ?? null,
                'tags' => $tags,
                'image' => $local ? null : $thumb,
                'image_local' => $local,
                'author' => $maps['users'][(int) $r['post_author']] ?? '',
                'draft' => ! in_array($r['post_status'], ['publish', 'future'], true),
                'scheduled' => $r['post_status'] === 'future',
            ]);
            $last = $id;
            $done++;
        }

        return ['last_id' => $last, 'processed' => $done, 'finished' => true];
    }

    /** @param array<string, mixed> $r */
    private function isPost(array $r): bool
    {
        return ($r['post_type'] ?? '') === 'post' && in_array($r['post_status'] ?? '', ['publish', 'draft', 'future', 'private', 'pending'], true);
    }

    /** @param array<string, mixed> $maps */
    private function imageUrl(int $attachment, array $maps): ?string
    {
        $file = $maps['files'][$attachment] ?? null;
        if ($this->pasta === false) {
            // pasta do site, subpasta (public_html/...) ou o .zip baixado da hospedagem
            $this->pasta = PastaAntiga::open($this->folder, 'wp-content/uploads');
        }
        if ($file && $this->pasta && ($local = $this->pasta->local('wp-content/uploads/'.$file, $temp))) {
            if ($temp) {
                $this->temps[] = $local;
            }

            return 'file://'.$local;
        }

        return $maps['attachments'][$attachment] ?? null;
    }

    /** Texto do WordPress com quebras de linha vira parágrafos (como o wpautop). */
    private function paragraphs(string $text): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '' || preg_match('/<p[\s>]/i', $text)) {
            return $text;
        }
        $blocks = preg_split('/\n\s*\n/', $text) ?: [];

        return implode("\n", array_map(fn ($b) => preg_match('/^\s*<(h\d|ul|ol|figure|blockquote|table|div|iframe)/i', $b) ? $b : '<p>'.nl2br(trim($b)).'</p>', $blocks));
    }
}
