<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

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

    /** Redes cujo vídeo pode virar um cartão que abre na rede social. */
    public const LINKABLE = ['youtube', 'vimeo', 'tiktok', 'instagram', 'facebook', 'x'];

    public const NAMES = ['youtube' => 'YouTube', 'vimeo' => 'Vimeo', 'tiktok' => 'TikTok', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'x' => 'X'];

    /**
     * O vídeo do YouTube é um Short (vídeo curto em pé), mesmo quando o link é youtu.be ou watch?v=?
     * O YouTube abre /shorts/ID só para Shorts; para os outros vídeos ele redireciona. O resultado fica guardado.
     */
    public static function youtubeShort(string $id): bool
    {
        if (strlen($id) !== 11 || ! config('portal.youtube_probe', true)) {
            return false;
        }
        $key = 'yt.short.'.$id;
        $guardado = Cache::get($key);
        if ($guardado !== null) {
            return (bool) $guardado;
        }
        try {
            $r = Http::withoutRedirecting()->timeout(4)->connectTimeout(2)
                ->withHeaders(['Accept-Language' => 'pt-BR,pt;q=0.9', 'User-Agent' => 'Mozilla/5.0 (compatible; PortalBot/1.0)'])
                ->head('https://www.youtube.com/shorts/'.$id);
        } catch (\Throwable) {
            Cache::put($key.'.falha', 1, 600);

            return false;
        }
        if ($r->status() === 200 || $r->redirect()) {
            $short = $r->status() === 200;
            Cache::put($key, $short, 60 * 60 * 24 * 90);

            return $short;
        }

        return false;
    }

    /** Vídeo em pé? (Reels, TikTok, Shorts) */
    public static function isVertical(string $url): bool
    {
        $p = self::provider($url);

        return $p === 'tiktok'
            || ($p === 'youtube' && (str_contains($url, '/shorts/') || self::youtubeShort((string) self::youtubeId($url))))
            || ($p === 'instagram' && (bool) preg_match('#/(reel|reels|tv)/#', $url))
            || ($p === 'facebook' && (bool) preg_match('#/(reel|reels)/#', $url));
    }

    /** Imagem do vídeo que não expira (YouTube). Outras redes: ver EmbedThumbnails. */
    public static function staticThumb(string $url): ?string
    {
        if (self::provider($url) === 'youtube' && ($id = self::youtubeId($url))) {
            return 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg';
        }

        return null;
    }

    /**
     * Cartão do vídeo que abre na rede social: só a imagem, o botão de play e a marca da rede.
     * A foto aparece inteira (sem corte), com o fundo preenchido pela própria imagem desfocada.
     *
     * @param  string|null  $thumb  caminho da biblioteca ou endereço https da imagem
     * @param  string|null  $fallback  imagem usada quando o vídeo não tem uma (a capa da matéria)
     */
    public static function card(string $url, ?string $thumb = null, string $format = 'auto', ?string $fallback = null, ?string $caption = null): string
    {
        $provider = self::provider($url) ?? 'link';
        $name = self::NAMES[$provider] ?? 'a rede social';
        $vertical = $format === 'vertical' || ($format === 'auto' && self::isVertical($url));
        $img = $thumb ? media_url($thumb, 'large') : null;
        $img ??= self::staticThumb($url) ?? $fallback;
        $label = ($caption ? $caption.' — ' : '').'assistir no '.$name;
        $icon = in_array($provider, ['youtube', 'tiktok', 'instagram', 'facebook', 'x'], true)
            ? view('site.partials.icon', ['n' => $provider, 'size' => 18])->render() : '';

        return '<a class="social-video social-video-'.e($provider).($vertical ? ' is-vertical' : '').'" href="'.e($url).'" target="_blank" rel="noopener nofollow" aria-label="'.e($label).'">'
            .'<span class="sv-media"'.($img ? ' style="--bg:url(\''.e($img).'\')"' : '').'>'
            .($img ? '<img src="'.e($img).'" alt="" loading="lazy" referrerpolicy="no-referrer">' : '')
            .'<span class="sv-play" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34"><path fill="currentColor" d="M8 5v14l11-7z"/></svg></span>'
            .'</span>'
            .'<span class="sv-bar">'.$icon.'<span>Assistir no '.e($name).'</span><svg class="sv-out" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M14 3h7v7h-2V6.4l-9.3 9.3-1.4-1.4L17.6 5H14zM5 5h6v2H7v10h10v-4h2v6H5z"/></svg></span>'
            .'</a>';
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
                $short = self::isVertical($url);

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
                $href = rawurlencode($url);
                $fb = static fn (string $tipo, string $texto, int $largura): string => 'https://www.facebook.com/plugins/'.$tipo.'.php?href='.$href.'&show_text='.$texto.'&width='.$largura;
                if (preg_match('#/(reel|reels)/#', $url)) {
                    // Reels são vídeos em pé: caixa vertical, sem cortar
                    return '<div class="embed-video embed-vertical"><iframe src="'.e($fb('video', 'false', 360)).'" title="Reel do Facebook" loading="lazy" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe></div>';
                }
                if (str_contains($url, '/videos/') || str_contains($url, 'fb.watch') || str_contains($url, '/watch')) {
                    return '<div class="embed-video"><iframe src="'.e($fb('video', 'false', 560)).'" title="Vídeo do Facebook" loading="lazy" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe></div>';
                }

                // publicação com texto e foto: altura própria, sem a caixa 16:9 que cortava o final
                return '<div class="embed-fb-post"><iframe src="'.e($fb('post', 'true', 500)).'" title="Publicação do Facebook" loading="lazy" allowfullscreen></iframe></div>';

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
