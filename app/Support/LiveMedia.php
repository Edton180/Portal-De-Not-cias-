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
 * Rádio online, TV ao vivo e clima. Tudo é opcional: se o link não foi digitado em
 * Painel › Configurações › Rádio, TV e extras, a função não aparece em lugar nenhum do site.
 */
final class LiveMedia
{
    /** Onde o player da rádio pode aparecer. */
    public const RADIO_PLACES = [
        'topbar' => 'Barra fixa no topo da tela',
        'float' => 'Botão flutuante no canto da tela',
        'header' => 'Botão "Ouça ao vivo" no cabeçalho',
        'footer' => 'Rodapé do site',
        'sidebar' => 'Coluna lateral das matérias',
    ];

    public const TV_PLACES = [
        'header' => 'Botão "TV ao vivo" no cabeçalho',
        'float' => 'Botão flutuante no canto da tela',
        'footer' => 'Link no rodapé',
        'sidebar' => 'Coluna lateral das matérias',
    ];

    private const DAYS = ['dom' => 0, 'seg' => 1, 'ter' => 2, 'qua' => 3, 'qui' => 4, 'sex' => 5, 'sab' => 6];

    public static function radioOn(): bool
    {
        if (! (bool) setting('radio.enabled')) {
            return false;
        }

        if (self::radioLive() !== null) {
            return true;
        }

        return AutoDj::isOn() ? AutoDj::available() : self::safeUrl((string) setting('radio.stream')) !== null;
    }

    /**
     * Programa ao vivo ligado agora (botão "No ar" do painel). Fontes: um vídeo/canal ao vivo do YouTube,
     * o link de outro áudio ao vivo, ou uma gravação do próprio sistema (lista de músicas/programas enviados).
     *
     * @return array{kind: string, url: ?string, embed: ?string, title: string, host: string, logo: ?string, playlist: ?int}|null
     */
    public static function radioLive(): ?array
    {
        if (! (bool) setting('radio.live_on')) {
            return null;
        }
        $kind = (string) setting('radio.live_kind', 'youtube');
        $title = trim((string) setting('radio.live_title')) ?: 'Programa ao vivo';
        $base = ['kind' => $kind, 'url' => null, 'embed' => null, 'title' => $title, 'host' => trim((string) setting('radio.live_host')),
            'logo' => setting('radio.live_logo') ? media_url(setting('radio.live_logo'), 'original') : null, 'playlist' => null];
        if ($kind === 'youtube') {
            $embed = self::youtubeEmbed((string) setting('radio.live_url'));

            return $embed ? ['embed' => $embed] + $base : null;
        }
        if ($kind === 'stream') {
            $url = self::safeUrl((string) setting('radio.live_url'));

            return $url ? ['url' => $url] + $base : null;
        }
        if ($kind === 'gravacao') {
            $id = (int) setting('radio.live_playlist');

            return $id > 0 && \App\Models\RadioPlaylist::whereKey($id)->exists() && AutoDj::available() ? ['playlist' => $id] + $base : null;
        }

        return null;
    }

    /** Endereço de incorporação (só áudio ao tocar) de um vídeo, live ou canal ao vivo do YouTube; null se o link não for do YouTube. */
    public static function youtubeEmbed(string $url): ?string
    {
        $url = trim($url);
        $q = 'autoplay=1&controls=0&playsinline=1&rel=0&modestbranding=1';
        if (preg_match('~^https://(?:www\.|m\.)?youtube\.com/channel/(UC[\w-]{20,24})(?:/live)?/?(?:[?#].*)?$~i', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/live_stream?channel='.$m[1].'&'.$q;
        }
        if (preg_match('~^https://(?:www\.|m\.)?youtube\.com/(?:watch\?(?:[^#]*&)?v=|live/|embed/|shorts/)([\w-]{11})~i', $url, $m)
            || preg_match('~^https://youtu\.be/([\w-]{11})~i', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1].'?'.$q;
        }

        return null;
    }

    public static function radioAt(string $place): bool
    {
        return self::radioOn() && in_array($place, (array) setting('radio.places', []), true);
    }

    public static function tvOn(): bool
    {
        return (bool) setting('tv.enabled') && self::tv() !== null;
    }

    public static function tvAt(string $place): bool
    {
        return self::tvOn() && in_array($place, (array) setting('tv.places', []), true);
    }

    public static function weatherOn(): bool
    {
        return (bool) setting('weather.enabled') && self::safeUrl((string) setting('weather.url')) !== null;
    }

    public static function podcastOn(): bool
    {
        return (bool) setting('podcast.enabled') && self::podcastLinks() !== [];
    }

    /** @return array<string, string> rótulo => link */
    public static function podcastLinks(): array
    {
        $out = [];
        foreach (['spotify' => 'Spotify', 'apple' => 'Apple Podcasts', 'youtube' => 'YouTube'] as $k => $label) {
            if (($u = self::safeUrl((string) setting('podcast.'.$k))) !== null) {
                $out[$label] = $u;
            }
        }
        if (($u = self::safeUrl((string) setting('podcast.other_url'))) !== null) {
            $out[(string) (setting('podcast.other_label') ?: 'Ouvir')] = $u;
        }

        return $out;
    }

    /** Só aceita endereços https:// ou http:// (nunca javascript:, data: etc.). */
    public static function safeUrl(string $url): ?string
    {
        $url = trim($url);

        return preg_match('#^https?://[^\s<>"\']+$#i', $url) === 1 ? $url : null;
    }

    public static function radioStream(): ?string
    {
        $live = self::radioLive();
        if ($live && $live['url']) {
            return $live['url'];
        }

        return self::safeUrl((string) setting('radio.stream'));
    }

    /** Estilos do player (cada um tem cores, formato e capa próprios). */
    public const RADIO_SKINS = [
        'moderno' => 'Moderno (capa grande e botão redondo)',
        'vinil' => 'Vinil (disco girando)',
        'neon' => 'Neon (escuro com equalizador colorido)',
        'claro' => 'Claro e limpo (minimalista)',
        'faixa' => 'Faixa (horizontal, bom para o topo)',
        'retro' => 'Retrô (rádio antiga, madeira e mostrador)',
        'vidro' => 'Vidro (translúcido, bonito sobre fotos)',
        'gradiente' => 'Gradiente (cores vivas da sua cor de destaque)',
    ];

    public static function radioSkin(): string
    {
        $skin = (string) setting('radio.skin', 'moderno');

        return array_key_exists($skin, self::RADIO_SKINS) ? $skin : 'moderno';
    }

    /** Cor de destaque do player (só aceita #rgb ou #rrggbb). */
    public static function radioColor(): ?string
    {
        $c = trim((string) setting('radio.color'));

        return preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $c) === 1 ? $c : null;
    }

    /**
     * Grade da rádio: a lista montada no painel (programa, locutor, horário, dias) mais as linhas de texto antigas.
     *
     * @return list<array{days: list<int>, from: int, to: int, name: string, label: string, host: string, desc: string}>
     */
    public static function radioRows(): array
    {
        $rows = [];
        foreach ((array) setting('radio.grade', []) as $g) {
            if (! is_array($g) || trim((string) ($g['name'] ?? '')) === '') {
                continue;
            }
            $days = array_values(array_unique(array_filter(array_map('intval', (array) ($g['days'] ?? [])), fn ($d) => $d >= 0 && $d <= 6)));
            if (! preg_match('/^(\d{1,2}):(\d{2})$/', (string) ($g['from'] ?? ''), $a) || ! preg_match('/^(\d{1,2}):(\d{2})$/', (string) ($g['to'] ?? ''), $b)) {
                continue;
            }
            $from = (int) $a[1] * 60 + (int) $a[2];
            $to = (int) $b[1] * 60 + (int) $b[2];
            if ($days === [] || $from > 1439 || $to > 1440) {
                continue;
            }
            $rows[] = ['days' => $days, 'from' => $from, 'to' => $to, 'name' => trim((string) $g['name']), 'label' => self::daysLabel($days), 'host' => trim((string) ($g['host'] ?? '')), 'desc' => trim((string) ($g['desc'] ?? '')), 'playlist' => ((int) ($g['playlist'] ?? 0)) ?: null];
        }
        foreach (self::parseSchedule((string) setting('radio.schedule')) as $r) {
            $rows[] = $r + ['host' => '', 'desc' => '', 'playlist' => null];
        }

        return $rows;
    }

    /** @param list<int> $days */
    public static function daysLabel(array $days): string
    {
        $names = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
        sort($days);
        if (count($days) === 7) {
            return 'Todos os dias';
        }
        if ($days === [1, 2, 3, 4, 5]) {
            return 'Seg a Sex';
        }

        return implode(', ', array_map(fn ($d) => $names[$d], $days));
    }

    /** Programa no ar agora (linha completa) ou null. */
    public static function radioOnAir(): ?array
    {
        // programa ao vivo ligado no painel tem prioridade sobre a grade
        if ($live = self::radioLive()) {
            return ['days' => [], 'from' => 0, 'to' => 0, 'name' => $live['title'], 'label' => $live['title'], 'host' => $live['host'], 'desc' => '', 'playlist' => $live['playlist'], 'live' => true];
        }

        return self::rowNow(self::radioRows());
    }

    /** Próximo programa (nas próximas 48 h): nome, locutor e quando começa. */
    public static function radioNext(): ?array
    {
        $now = now();
        $minute = $now->hour * 60 + $now->minute;
        $best = null;
        foreach (self::radioRows() as $row) {
            foreach ([0, 1, 2] as $offset) {
                $dow = ($now->dayOfWeek + $offset) % 7;
                if (! in_array($dow, $row['days'], true)) {
                    continue;
                }
                $start = $offset * 1440 + $row['from'];
                if ($start <= $minute) {
                    continue;
                }
                if ($best === null || $start < $best['start']) {
                    $when = ($offset === 0 ? 'Hoje' : ($offset === 1 ? 'Amanhã' : 'Depois')).' às '.sprintf('%02d:%02d', intdiv($row['from'], 60), $row['from'] % 60);
                    $best = ['start' => $start, 'name' => $row['name'], 'host' => $row['host'], 'when' => $when];
                }
                break;
            }
        }

        return $best;
    }

    /** Grade da semana para a página da rádio: dia (0-6) => programas por horário. */
    public static function radioWeek(): array
    {
        $week = [];
        foreach (self::radioRows() as $row) {
            foreach ($row['days'] as $d) {
                $week[$d][] = $row;
            }
        }
        foreach ($week as &$list) {
            usort($list, fn ($a, $b) => $a['from'] <=> $b['from']);
        }
        unset($list);
        ksort($week);

        return $week;
    }

    public static function fmtMinute(int $m): string
    {
        return sprintf('%02d:%02d', intdiv($m, 60) % 24, $m % 60);
    }

    /** Programa no ar agora: pela programação por horário; se não houver, o texto digitado. */
    public static function radioNow(): ?string
    {
        $row = self::radioOnAir();

        return $row['name'] ?? (setting('radio.program') ?: null);
    }

    public static function tvNow(): ?string
    {
        return self::nowIn((string) setting('tv.schedule'));
    }

    /**
     * Programação: uma linha por programa, no formato "dias horário-horário nome".
     * Ex.: "Seg-Sex 06:00-09:00 Comando da Madrugada" ou "Sab,Dom 10:00-12:00 Domingo Total".
     *
     * @return list<array{days: list<int>, from: int, to: int, name: string, label: string}>
     */
    public static function parseSchedule(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            if (! preg_match('/^\s*([^\s]+)\s+(\d{1,2}):(\d{2})\s*[-–a]\s*(\d{1,2}):(\d{2})\s+(.+?)\s*$/iu', $line, $m)) {
                continue;
            }
            $days = self::parseDays($m[1]);
            $from = (int) $m[2] * 60 + (int) $m[3];
            $to = (int) $m[4] * 60 + (int) $m[5];
            if ($days === [] || $from > 1439 || $to > 1440) {
                continue;
            }
            $out[] = ['days' => $days, 'from' => $from, 'to' => $to, 'name' => trim($m[6]), 'label' => $m[1]];
        }

        return $out;
    }

    private static function nowIn(string $text): ?string
    {
        return self::rowNow(self::parseSchedule($text))['name'] ?? null;
    }

    /** @param list<array<string, mixed>> $rows */
    private static function rowNow(array $rows): ?array
    {
        $now = now();
        $minute = $now->hour * 60 + $now->minute;
        foreach ($rows as $row) {
            $inDay = in_array($now->dayOfWeek, $row['days'], true);
            // programa que passa da meia-noite (ex.: 22:00-02:00)
            $inTime = $row['to'] > $row['from'] ? ($minute >= $row['from'] && $minute < $row['to']) : ($minute >= $row['from'] || $minute < $row['to']);
            if ($inDay && $inTime) {
                return $row;
            }
        }

        return null;
    }

    /** @return list<int> */
    private static function parseDays(string $token): array
    {
        $token = mb_strtolower(strtr($token, ['á' => 'a', 'Á' => 'a', 'ç' => 'c', 'Ç' => 'c']));
        if (in_array($token, ['todos', 'diario', 'diaria', 'todosdias', 'seg-dom'], true)) {
            return [0, 1, 2, 3, 4, 5, 6];
        }
        $days = [];
        foreach (explode(',', $token) as $part) {
            if (str_contains($part, '-')) {
                [$a, $b] = array_pad(explode('-', $part, 2), 2, '');
                $a = self::DAYS[mb_substr($a, 0, 3)] ?? null;
                $b = self::DAYS[mb_substr($b, 0, 3)] ?? null;
                if ($a === null || $b === null) {
                    return [];
                }
                for ($d = $a; ; $d = ($d + 1) % 7) {
                    $days[] = $d;
                    if ($d === $b) {
                        break;
                    }
                }
            } else {
                $d = self::DAYS[mb_substr($part, 0, 3)] ?? null;
                if ($d === null) {
                    return [];
                }
                $days[] = $d;
            }
        }

        return array_values(array_unique($days));
    }

    /**
     * Transmissão de TV: aceita link do YouTube (vídeo, "ao vivo" ou canal), endereço .m3u8 (HLS),
     * código "iframe" copiado de qualquer plataforma (só o endereço https é aproveitado) ou o
     * link da página de incorporação.
     *
     * @return array{type: 'iframe'|'hls', src: string}|null
     */
    public static function tv(): ?array
    {
        $raw = trim((string) setting('tv.source'));
        if ($raw === '') {
            return null;
        }
        if (stripos($raw, '<iframe') !== false) {
            if (! preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $raw, $m)) {
                return null;
            }
            $raw = html_entity_decode($m[1]);
            if (str_starts_with($raw, '//')) {
                $raw = 'https:'.$raw;
            }
        }
        $url = self::safeUrl($raw);
        if ($url === null) {
            return null;
        }
        if (preg_match('#\.m3u8(\?|$)#i', $url)) {
            return ['type' => 'hls', 'src' => $url];
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'], true)) {
            $id = null;
            if ($host === 'youtu.be') {
                $id = trim($path, '/');
            } elseif (! empty($q['v'])) {
                $id = (string) $q['v'];
            } elseif (preg_match('#^/(?:embed|live|shorts)/([A-Za-z0-9_\-]{6,20})#', $path, $m)) {
                $id = $m[1];
            }
            if ($id !== null && preg_match('/^[A-Za-z0-9_\-]{6,20}$/', $id)) {
                return ['type' => 'iframe', 'src' => 'https://www.youtube-nocookie.com/embed/'.$id.'?rel=0'];
            }
            if (preg_match('#^/channel/(UC[A-Za-z0-9_\-]{10,30})#', $path, $m)) {
                return ['type' => 'iframe', 'src' => 'https://www.youtube-nocookie.com/embed/live_stream?channel='.$m[1].'&rel=0'];
            }

            return null;
        }

        return ['type' => 'iframe', 'src' => $url];
    }

    /**
     * Códigos curtos para matérias e páginas: um parágrafo só com [radio] ou [tv] vira o player.
     * Se a função não está ativa, o parágrafo some (o leitor nunca vê o código).
     */
    public static function shortcodes(string $html): string
    {
        if (! str_contains($html, '[')) {
            return $html;
        }

        return (string) preg_replace_callback('~<p[^>]*>\s*\[(radio|tv)\]\s*</p>~i', function (array $m): string {
            if (strtolower($m[1]) === 'radio') {
                return self::radioOn() ? view('site.partials.radio-player', ['variant' => 'block'])->render() : '';
            }

            return self::tvOn() ? view('site.partials.tv-embed')->render() : '';
        }, $html);
    }

    /** Programação formatada para exibir na página. @return list<array{label: string, time: string, name: string}> */
    public static function scheduleRows(string $text): array
    {
        return array_map(fn ($r) => [
            'label' => $r['label'],
            'time' => sprintf('%02d:%02d às %02d:%02d', intdiv($r['from'], 60), $r['from'] % 60, intdiv($r['to'], 60) % 24, $r['to'] % 60),
            'name' => $r['name'],
        ], self::parseSchedule($text));
    }
}
