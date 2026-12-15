<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Limpa o HTML que vem do editor de notícias: só ficam as marcações de texto da lista abaixo, sem
 * scripts, estilos, eventos (onclick...) nem links "javascript:". Vídeos e posts de redes sociais entram
 * como <figure class="embed" data-embed-url="..."> e são montados na hora de mostrar (Embed).
 */
final class HtmlSanitizer
{
    /** @var array<string, list<string>> etiqueta => atributos permitidos */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'h2' => ['id'], 'h3' => ['id'], 'h4' => ['id'],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'mark' => [], 'sub' => [], 'sup' => [], 'small' => [], 'span' => ['style'],
        'a' => ['href', 'title', 'target', 'rel'],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => ['class'], 'cite' => [], 'q' => [],
        'figure' => ['class', 'data-embed-url', 'data-embed-mode', 'data-embed-format', 'data-embed-thumb', 'data-credito', 'data-credito-pos', 'data-credito-fundo', 'data-credito-texto', 'data-credito-opac', 'data-credito-opac-txt'], 'figcaption' => [],
        'video' => ['src', 'poster', 'width', 'height'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'hr' => [], 'pre' => [], 'code' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'], 'caption' => [],
    ];

    /** Removidas com todo o conteúdo. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'link', 'meta', 'base', 'noscript', 'template', 'head', 'title', 'frame', 'frameset', 'applet', 'audio', 'source', 'track'];

    private const ALLOWED_CLASSES = ['embed', 'destaque', 'citacao', 'leia-tambem', 'video-file'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__root');
        if (! $root instanceof DOMElement) {
            return '';
        }
        self::walk($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        // parágrafos vazios deixados pelo editor
        return trim((string) preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out));
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }

            if (! array_key_exists($tag, self::ALLOWED)) {
                // div, span, font...: mantém o conteúdo e tira a etiqueta (div vira parágrafo)
                self::walk($child);
                if ($tag === 'div' && $child->childNodes->length > 0 && ! self::hasBlockChild($child)) {
                    $p = $child->ownerDocument->createElement('p');
                    while ($child->firstChild) {
                        $p->appendChild($child->firstChild);
                    }
                    $node->replaceChild($p, $child);
                } else {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                }

                continue;
            }

            self::cleanAttributes($child, $tag);

            // span só fica quando tem cor de letra ou de fundo válida; sem isso, mantém só o conteúdo
            if ($tag === 'span' && ! $child->hasAttribute('style')) {
                self::walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            if ($tag === 'figure' && $child->hasAttribute('data-embed-url')) {
                $url = $child->getAttribute('data-embed-url');
                if (! Embed::supports($url)) {
                    $node->removeChild($child);

                    continue;
                }
                // a figura de vídeo/rede social não leva outro conteúdo além da legenda
                foreach (iterator_to_array($child->childNodes) as $inner) {
                    if (! ($inner instanceof DOMElement && strtolower($inner->tagName) === 'figcaption')) {
                        $child->removeChild($inner);
                    }
                }
                $child->setAttribute('class', 'embed');
            }

            if ($tag === 'video' && ! $child->hasAttribute('src')) {
                $node->removeChild($child);

                continue;
            }

            if ($tag === 'img' && ! $child->hasAttribute('src')) {
                $node->removeChild($child);

                continue;
            }

            self::walk($child);
        }
    }

    /** Do estilo só passam cor da letra e cor de fundo, em código de cor; tudo o mais é descartado. */
    public static function cleanStyle(string $style): string
    {
        $out = [];
        foreach (explode(';', $style) as $decl) {
            if (! str_contains($decl, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $decl, 2));
            $prop = strtolower($prop);
            if (! in_array($prop, ['color', 'background-color', 'background'], true)) {
                continue;
            }
            $hex = self::colorToHex($val);
            if ($hex !== null) {
                $out[$prop === 'color' ? 'color' : 'background-color'] = $hex;
            }
        }
        $txt = '';
        foreach ($out as $p => $h) {
            $txt .= $p.':'.$h.';';
        }

        return $txt;
    }

    private static function colorToHex(string $v): ?string
    {
        $v = strtolower(trim($v));
        if (preg_match('/^#([0-9a-f]{6})$/', $v, $m)) {
            return '#'.$m[1];
        }
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $v, $m)) {
            return '#'.$m[1].$m[1].$m[2].$m[2].$m[3].$m[3];
        }
        if (preg_match('/^rgba?\(\s*(\d{1,3})\s*[, ]\s*(\d{1,3})\s*[, ]\s*(\d{1,3})\s*(?:[,\/]\s*([\d.]+%?)\s*)?\)$/', $v, $m)) {
            if (isset($m[4]) && (float) $m[4] === 0.0) {
                return null;
            }
            foreach ([1, 2, 3] as $i) {
                if ((int) $m[$i] > 255) {
                    return null;
                }
            }

            return sprintf('#%02x%02x%02x', $m[1], $m[2], $m[3]);
        }

        return null;
    }

    private static function hasBlockChild(DOMElement $el): bool
    {
        foreach ($el->childNodes as $c) {
            if ($c instanceof DOMElement && in_array(strtolower($c->tagName), ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'blockquote', 'figure', 'table', 'pre', 'hr'], true)) {
                return true;
            }
        }

        return false;
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = self::ALLOWED[$tag];
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            if (! in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->name);

                continue;
            }
            $value = trim($attr->value);
            if ($name === 'style') {
                $limpo = self::cleanStyle($value);
                $limpo === '' ? $el->removeAttribute($attr->name) : $el->setAttribute('style', $limpo);

                continue;
            }
            if (in_array($name, ['href', 'src'], true) && ! self::safeUrl($value, $name === 'src')) {
                $el->removeAttribute($attr->name);
            }
            if (in_array($name, ['width', 'height', 'colspan', 'rowspan'], true) && ! ctype_digit($value)) {
                $el->removeAttribute($attr->name);
            }
            if ($name === 'class') {
                $classes = array_intersect(preg_split('/\s+/', $value) ?: [], self::ALLOWED_CLASSES);
                $classes ? $el->setAttribute('class', implode(' ', $classes)) : $el->removeAttribute('class');
            }
            if ($name === 'id' && ! preg_match('/^[a-z][a-z0-9\-_]{0,60}$/i', $value)) {
                $el->removeAttribute('id');
            }
            if ($name === 'data-embed-mode' && ! in_array($value, ['site', 'link'], true)) {
                $el->removeAttribute($attr->name);
            }
            if ($name === 'data-embed-format' && ! in_array($value, ['auto', 'vertical', 'horizontal'], true)) {
                $el->removeAttribute($attr->name);
            }
            if ($name === 'data-embed-thumb' && ! self::safeUrl($value, true) && ! preg_match('#^[A-Za-z0-9_\-/]+\.(jpe?g|png|webp|gif)$#i', $value)) {
                $el->removeAttribute($attr->name);
            }
            if ($name === 'data-credito-pos' && ! isset(CreditTag::POSITIONS[$value])) {
                $el->removeAttribute($attr->name);
            }
            if (in_array($name, ['data-credito-opac', 'data-credito-opac-txt'], true) && (! ctype_digit($value) || (int) $value > 100)) {
                $el->removeAttribute($attr->name);
            }
            if (in_array($name, ['data-credito-fundo', 'data-credito-texto'], true) && ! preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                $el->removeAttribute($attr->name);
            }
            if ($name === 'data-credito') {
                $texto = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', strip_tags($value)) ?? '');
                $texto === '' ? $el->removeAttribute($attr->name) : $el->setAttribute($attr->name, mb_substr($texto, 0, 150));
            }
            if ($tag === 'video' && in_array($name, ['src', 'poster'], true) && ! self::localUpload($value)) {
                $el->removeAttribute($attr->name);
            }
        }

        if ($tag === 'a') {
            if ($el->getAttribute('target') !== '_blank') {
                $el->removeAttribute('target');
            }
            if ($el->getAttribute('target') === '_blank') {
                $rel = array_unique(array_merge(preg_split('/\s+/', $el->getAttribute('rel')) ?: [], ['noopener']));
                $el->setAttribute('rel', trim(implode(' ', array_intersect($rel, ['noopener', 'noreferrer', 'nofollow', 'sponsored', 'ugc']))));
            } elseif ($el->hasAttribute('rel')) {
                $rel = array_intersect(preg_split('/\s+/', $el->getAttribute('rel')) ?: [], ['nofollow', 'sponsored', 'ugc', 'noopener', 'noreferrer']);
                $rel ? $el->setAttribute('rel', implode(' ', $rel)) : $el->removeAttribute('rel');
            }
        }
        if ($tag === 'img') {
            $el->setAttribute('loading', 'lazy');
        }
        if ($tag === 'video') {
            // vídeo enviado à biblioteca: sempre com controles, sem tocar sozinho
            $el->setAttribute('controls', '');
            $el->setAttribute('playsinline', '');
            $el->setAttribute('preload', 'metadata');
        }
    }

    /** Só arquivos que existem na biblioteca do próprio portal (pasta uploads). */
    private static function localUpload(string $url): bool
    {
        if (str_contains($url, '..')) {
            return false;
        }
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (! preg_match('#/uploads/([A-Za-z0-9_\-/.]+\.(mp4|webm|mov|ogv|m4v|jpe?g|png|webp))$#i', $path, $m)) {
            return false;
        }

        return is_file(public_path('uploads/'.$m[1]));
    }

    private static function safeUrl(string $url, bool $image): bool
    {
        if ($url === '') {
            return false;
        }
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }
        if (! $image && str_starts_with($url, '#')) {
            return true;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $image ? in_array($scheme, ['http', 'https'], true) : in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
    }

    /** Texto simples (comentários, atualizações ao vivo): escapa tudo e transforma quebras e links. */
    public static function plainText(string $text): string
    {
        $escaped = e(trim($text));
        $escaped = (string) preg_replace('#\bhttps?://[^\s<]+#i', '<a href="$0" target="_blank" rel="nofollow ugc noopener">$0</a>', $escaped);

        return nl2br($escaped);
    }
}
