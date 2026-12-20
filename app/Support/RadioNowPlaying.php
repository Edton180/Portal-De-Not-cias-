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
 * "Tocando agora" (artista, música e capa). Só funciona se o link da página de status do servidor
 * de rádio foi digitado em Configurações. O servidor do portal consulta o link (com cache de 15 s),
 * então muitos ouvintes não sobrecarregam a rádio. Entende Icecast (status-json.xsl),
 * Shoutcast 2 (stats?json=1) e AzuraCast (/api/nowplaying/...).
 */
final class RadioNowPlaying
{
    /** @return array{title: string, artist: string, art: ?string}|null */
    public static function current(): ?array
    {
        $url = LiveMedia::safeUrl((string) setting('radio.nowplaying_url'));
        if ($url === null || ! self::isPublicHost($url)) {
            return null;
        }

        return Cache::remember('radio.nowplaying.'.md5($url), 15, function () use ($url): ?array {
            try {
                $res = Http::timeout(4)->withOptions(['allow_redirects' => false])->acceptJson()->get($url);
            } catch (\Throwable) {
                return null;
            }
            if (! $res->successful()) {
                return null;
            }

            return self::parse((array) $res->json(), (string) setting('radio.stream'));
        });
    }

    /** @return array{title: string, artist: string, art: ?string}|null */
    public static function parse(array $json, string $stream = ''): ?array
    {
        $title = $artist = '';
        $art = null;

        if (isset($json['now_playing']['song']) || isset($json[0]['now_playing']['song'])) {            // AzuraCast
            $song = $json['now_playing']['song'] ?? $json[0]['now_playing']['song'];
            $artist = (string) ($song['artist'] ?? '');
            $title = (string) ($song['title'] ?? ($song['text'] ?? ''));
            $art = $song['art'] ?? null;
        } elseif (isset($json['icestats'])) {                                                       // Icecast
            $src = $json['icestats']['source'] ?? null;
            if (is_array($src) && array_is_list($src)) {
                $path = (string) parse_url($stream, PHP_URL_PATH);
                $pick = null;
                foreach ($src as $one) {
                    if ($path !== '' && str_ends_with((string) parse_url((string) ($one['listenurl'] ?? ''), PHP_URL_PATH), $path)) {
                        $pick = $one;
                        break;
                    }
                }
                $src = $pick ?? ($src[0] ?? null);
            }
            if (is_array($src)) {
                $artist = (string) ($src['artist'] ?? '');
                $title = (string) ($src['title'] ?? ($src['yp_currently_playing'] ?? ''));
            }
        } elseif (isset($json['songtitle'])) {                                                      // Shoutcast 2
            $title = (string) $json['songtitle'];
        }

        if ($artist === '' && str_contains($title, ' - ')) {
            [$artist, $title] = array_map('trim', explode(' - ', $title, 2));
        }
        $title = trim(strip_tags($title));
        $artist = trim(strip_tags($artist));
        if ($title === '' && $artist === '') {
            return null;
        }

        return [
            'title' => mb_substr($title, 0, 120),
            'artist' => mb_substr($artist, 0, 120),
            'art' => is_string($art) && str_starts_with($art, 'https://') && LiveMedia::safeUrl($art) ? $art : null,
        ];
    }

    /** Barra endereços internos (localhost, rede privada): o portal nunca consulta a rede de dentro do servidor. */
    public static function isPublicHost(string $url): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        if ($host === '' || strcasecmp($host, 'localhost') === 0) {
            return false;
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if ($ips === []) {
            return false;
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
