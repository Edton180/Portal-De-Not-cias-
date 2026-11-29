<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

/**
 * Vídeos e posts de redes sociais dentro das notícias. O editor guarda só o endereço; o código de
 * incorporação é montado aqui, sempre pelo formato oficial de cada rede.
 */
final class Embed
{
    public static function provider(string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = (string) preg_replace('/^(www|m|mobile)\./', '', $host);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return match (true) {
            in_array($host, ['youtube.com', 'youtu.be', 'youtube-nocookie.com'], true) => 'youtube',
            $host === 'vimeo.com' || $host === 'player.vimeo.com' => 'vimeo',
            $host === 'tiktok.com' || str_ends_with($host, '.tiktok.com') => 'tiktok',
            $host === 'instagram.com' => 'instagram',
            in_array($host, ['twitter.com', 'x.com'], true) => 'x',
            in_array($host, ['facebook.com', 'fb.watch'], true) => 'facebook',
            $host === 'open.spotify.com' => 'spotify',
            in_array($host, ['google.com', 'maps.google.com'], true) && str_contains($url, '/maps') => 'maps',
            default => null,
        };
    }

    public static function supports(string $url): bool
    {
        return self::provider($url) !== null;
    }

    public static function youtubeId(string $url): ?string
    {
        if (preg_match('#(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})#', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    public static function render(string $url): string
    {
        $provider = self::provider($url);
        $safe = e($url);

        switch ($provider) {
            case 'youtube':
                $id = self::youtubeId($url);
                if ($id === null) {
                    return '';
                }
                $short = str_contains($url, '/shorts/');

                return '<div class="embed-video'.($short ? ' embed-vertical' : '').'"><iframe src="https://www.youtube-nocookie.com/embed/'.$id.'" title="Vídeo do YouTube" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>';

            case 'vimeo':
                if (! preg_match('#vimeo\.com/(?:video/)?(\d+)#', $url, $m)) {
                    return '';
                }

                return '<div class="embed-video"><iframe src="https://player.vimeo.com/video/'.$m[1].'" title="Vídeo do Vimeo" loading="lazy" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>';

            case 'tiktok':
                $id = preg_match('#/video/(\d+)#', $url, $m) ? $m[1] : '';

                return '<blockquote class="tiktok-embed" cite="'.$safe.'"'.($id ? ' data-video-id="'.$id.'"' : '').' style="max-width:605px;min-width:300px"><section><a href="'.$safe.'" target="_blank" rel="noopener">Ver no TikTok</a></section></blockquote><script async src="https://www.tiktok.com/embed.js"></script>';

            case 'instagram':
                return '<blockquote class="instagram-media" data-instgrm-permalink="'.$safe.'" data-instgrm-version="14" style="max-width:540px;width:100%"><a href="'.$safe.'" target="_blank" rel="noopener">Ver no Instagram</a></blockquote><script async src="https://www.instagram.com/embed.js"></script>';

            case 'x':
                return '<blockquote class="twitter-tweet" data-dnt="true"><a href="'.e(str_replace('x.com', 'twitter.com', $url)).'">Ver no X</a></blockquote><script async src="https://platform.twitter.com/widgets.js"></script>';

            case 'facebook':
                return '<div class="embed-video"><iframe src="https://www.facebook.com/plugins/'.(str_contains($url, '/videos/') || str_contains($url, 'fb.watch') ? 'video' : 'post').'.php?href='.rawurlencode($url).'&show_text=true" title="Publicação do Facebook" loading="lazy" allowfullscreen></iframe></div>';

            case 'spotify':
                $path = (string) parse_url($url, PHP_URL_PATH);
                $path = (string) preg_replace('#^/(intl-[a-z]+/)?#', '/', $path);

                return '<iframe class="embed-audio" src="https://open.spotify.com/embed'.e($path).'" title="Spotify" loading="lazy" height="152" allow="encrypted-media"></iframe>';

            case 'maps':
                return '<div class="embed-video"><iframe src="'.$safe.(str_contains($url, 'output=embed') || str_contains($url, '/embed') ? '' : (str_contains($url, '?') ? '&' : '?').'output=embed').'" title="Mapa" loading="lazy"></iframe></div>';
        }

        return '';
    }
}
