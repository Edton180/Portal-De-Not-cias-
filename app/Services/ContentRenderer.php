<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Models\Post;
use App\Support\CreditTag;
use App\Support\Embed;
use App\Support\LiveMedia;
use DOMDocument;
use DOMElement;

/**
 * Monta o texto da notícia para o leitor: troca as figuras de vídeo/rede social pelo código oficial,
 * coloca o anúncio "dentro do texto" depois do parágrafo configurado e o "Leia também" mais adiante.
 */
final class ContentRenderer
{
    public function __construct(private readonly AdService $ads) {}

    public function render(Post $post, ?Post $readAlso = null): string
    {
        $html = (string) $post->body;
        if (trim($html) === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__root');
        if (! $root instanceof DOMElement) {
            return $html;
        }

        $replacements = [];
        $i = 0;
        foreach (iterator_to_array($doc->getElementsByTagName('figure')) as $figure) {
            /** @var DOMElement $figure */
            $url = $figure->getAttribute('data-embed-url');
            if ($url === '') {
                continue;
            }
            $caption = '';
            foreach ($figure->getElementsByTagName('figcaption') as $fc) {
                $caption = '<figcaption>'.e($fc->textContent).'</figcaption>';
            }
            $marker = '@@EMBED'.$i++.'@@';
            $html = $figure->getAttribute('data-embed-mode') === 'link' && in_array(Embed::provider($url), Embed::LINKABLE, true)
                ? Embed::card($url, $figure->getAttribute('data-embed-thumb') ?: null, $figure->getAttribute('data-embed-format') ?: 'auto', $post->coverUrl('large'), trim($figure->textContent) ?: null)
                : Embed::render($url);
            $replacements[$marker] = '<figure class="embed">'.$html.$caption.'</figure>';
            $figure->parentNode?->replaceChild($doc->createTextNode($marker), $figure);
        }

        // fotos com crédito: a etiqueta fica sobre a imagem (a legenda continua embaixo)
        $defaultPos = CreditTag::default();
        foreach (iterator_to_array($doc->getElementsByTagName('figure')) as $figure) {
            /** @var DOMElement $figure */
            $credit = trim($figure->getAttribute('data-credito'));
            $img = $figure->getElementsByTagName('img')->item(0);
            if ($credit === '' || ! $img instanceof DOMElement) {
                continue;
            }
            $pos = CreditTag::normalize($figure->getAttribute('data-credito-pos') ?: $defaultPos, $defaultPos);
            $fundo = preg_match('/^#[0-9a-fA-F]{6}$/', $figure->getAttribute('data-credito-fundo')) ? $figure->getAttribute('data-credito-fundo') : '';
            $texto = preg_match('/^#[0-9a-fA-F]{6}$/', $figure->getAttribute('data-credito-texto')) ? $figure->getAttribute('data-credito-texto') : '';
            $opac = ctype_digit($figure->getAttribute('data-credito-opac')) ? max(0, min(100, (int) $figure->getAttribute('data-credito-opac'))) : null;
            $opacT = ctype_digit($figure->getAttribute('data-credito-opac-txt')) ? max(0, min(100, (int) $figure->getAttribute('data-credito-opac-txt'))) : null;
            $figure->removeAttribute('data-credito-opac');
            $figure->removeAttribute('data-credito-opac-txt');
            $figure->removeAttribute('data-credito');
            $figure->removeAttribute('data-credito-pos');
            $figure->removeAttribute('data-credito-fundo');
            $figure->removeAttribute('data-credito-texto');
            if ($pos === 'below') {
                $fc = $figure->getElementsByTagName('figcaption')->item(0);
                if (! $fc) {
                    $fc = $doc->createElement('figcaption');
                    $figure->appendChild($fc);
                }
                $span = $doc->createElement('span', ' — '.$credit);
                $span->setAttribute('class', 'credit');
                if ($texto !== '') {
                    $span->setAttribute('style', 'color:'.$texto);
                }
                $fc->appendChild($span);

                continue;
            }
            $wrap = $doc->createElement('span');
            $wrap->setAttribute('class', 'foto-etq');
            $img->parentNode?->replaceChild($wrap, $img);
            $wrap->appendChild($img);
            $tag = $doc->createElement('span');
            $tag->setAttribute('class', 'etq etq-'.$pos);
            if ($fundo !== '' || $texto !== '' || $opac !== null || $opacT !== null) {
                $tag->setAttribute('style', ($fundo !== '' ? '--etiq-bg:'.$fundo.';' : '').($opac !== null ? '--etiq-op:'.$opac.'%;' : '').($opacT !== null ? '--etiq-top:'.$opacT.'%;' : '').($texto !== '' ? '--etiq-txt:'.$texto.';' : ''));
            }
            $tag->appendChild($doc->createTextNode($credit));
            $wrap->appendChild($tag);
        }

        $adEvery = (int) setting('ads.inside_repeat', 0);
        $adAfter = max(1, (int) setting('ads.inside_paragraph', 3));
        // lista de parágrafos escolhidos (ex.: "2, 5, 9") tem preferência
        $adList = array_values(array_unique(array_filter(array_map('intval', preg_split('/[\s,;]+/', (string) setting('ads.inside_list', '')) ?: []), fn ($n) => $n > 0)));
        $maxAds = $adList ? 8 : 4;
        $readAfter = ($adList[0] ?? $adAfter) + 2;
        $paragraphs = 0;
        $adsPlaced = 0;
        foreach (iterator_to_array($root->childNodes) as $node) {
            if (! ($node instanceof DOMElement && strtolower($node->tagName) === 'p')) {
                continue;
            }
            $paragraphs++;
            $wantsAd = $adList
                ? in_array($paragraphs, $adList, true)
                : $paragraphs === $adAfter || ($adEvery > 0 && $paragraphs > $adAfter && ($paragraphs - $adAfter) % $adEvery === 0);
            if ($wantsAd && $adsPlaced < $maxAds) {
                $marker = '@@AD'.$adsPlaced++.'@@';
                $replacements[$marker] = '__AD__';
                $this->insertAfter($doc, $node, $marker);
            }
            if ($readAlso && $paragraphs === $readAfter) {
                $marker = '@@READ@@';
                $replacements[$marker] = view('site.partials.read-also', ['item' => $readAlso])->render();
                $this->insertAfter($doc, $node, $marker);
            }
        }

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        foreach ($replacements as $marker => $content) {
            if ($content === '__AD__') {
                $content = $post->semAnuncios() ? '' : $this->ads->render('article_inside', ['category_id' => $post->category_id, 'post_id' => $post->id, 'repeat' => true]);
            }
            $out = str_replace($marker, $content, $out);
        }

        return LiveMedia::shortcodes($out);
    }

    private function insertAfter(DOMDocument $doc, DOMElement $node, string $marker): void
    {
        $text = $doc->createTextNode($marker);
        $node->nextSibling ? $node->parentNode?->insertBefore($text, $node->nextSibling) : $node->parentNode?->appendChild($text);
    }
}
