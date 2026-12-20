<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Support\Embed;
use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Busca a imagem (miniatura) dos vídeos das redes e guarda na biblioteca do portal, porque os
 * endereços das imagens do TikTok e do Vimeo expiram. YouTube: imagem pública e fixa.
 * Instagram e Facebook não liberam a imagem sem login: nesses usa-se a imagem escolhida no editor
 * ou a capa da matéria.
 */
final class EmbedThumbnails
{
    public function __construct(private readonly MediaService $media) {}

    /** Caminho na biblioteca da imagem do vídeo, ou null. */
    public function thumbFor(string $url): ?string
    {
        $provider = Embed::provider($url);
        if (! in_array($provider, ['youtube', 'tiktok', 'vimeo'], true)) {
            return null;
        }
        $key = 'embed.thumb.'.md5($url);
        $cached = Cache::get($key);
        if (is_string($cached) && is_file(public_path('uploads/'.$cached))) {
            return $cached;
        }
        try {
            $image = match ($provider) {
                'youtube' => $this->youtube($url),
                'tiktok' => $this->oembed('https://www.tiktok.com/oembed?url='.rawurlencode($url)),
                'vimeo' => $this->oembed('https://vimeo.com/api/oembed.json?width=1280&url='.rawurlencode($url)),
            };
            if (! $image) {
                return null;
            }
            $res = Http::timeout(15)->withHeaders(['User-Agent' => 'Mozilla/5.0 PortalDeNoticias/1.2'])->get($image);
            if (! $res->successful() || strlen($res->body()) < 500 || strlen($res->body()) > 15 * 1024 * 1024) {
                return null;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'thb');
            file_put_contents($tmp, $res->body());
            $path = $this->media->store(new UploadedFile($tmp, Str::slug($provider.'-video').'.jpg', null, null, true), auth()->user(), 'Vídeo do '.(Embed::NAMES[$provider] ?? $provider), null, 'videos')->path;
            @unlink($tmp);
            Cache::put($key, $path, now()->addDays(60));

            return $path;
        } catch (Throwable) {
            return null;
        }
    }

    /** Completa a imagem dos vídeos "abrir na rede" do texto que ainda não têm uma. */
    public function fill(string $html): string
    {
        if (! str_contains($html, 'data-embed-mode="link"')) {
            return $html;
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
        $changed = false;
        foreach ($doc->getElementsByTagName('figure') as $fig) {
            /** @var DOMElement $fig */
            if ($fig->getAttribute('data-embed-mode') !== 'link' || $fig->getAttribute('data-embed-thumb') !== '') {
                continue;
            }
            $url = $fig->getAttribute('data-embed-url');
            if (in_array(Embed::provider($url), ['tiktok', 'vimeo'], true) && ($path = $this->thumbFor($url))) {
                $fig->setAttribute('data-embed-thumb', $path);
                $changed = true;
            }
        }
        if (! $changed) {
            return $html;
        }
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private function youtube(string $url): ?string
    {
        $id = Embed::youtubeId($url);
        if (! $id) {
            return null;
        }
        // a versão grande nem sempre existe; a "hq" sempre existe
        $max = 'https://i.ytimg.com/vi/'.$id.'/maxresdefault.jpg';
        try {
            if (Http::timeout(8)->head($max)->successful()) {
                return $max;
            }
        } catch (Throwable) {
        }

        return 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg';
    }

    private function oembed(string $endpoint): ?string
    {
        $res = Http::timeout(12)->acceptJson()->withHeaders(['User-Agent' => 'Mozilla/5.0 PortalDeNoticias/1.2'])->get($endpoint);
        $thumb = $res->successful() ? (string) ($res->json('thumbnail_url') ?? '') : '';

        return str_starts_with($thumb, 'https://') ? $thumb : null;
    }
}
