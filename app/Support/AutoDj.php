<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use App\Models\RadioPlaylist;
use App\Models\RadioTrack;

/**
 * Rádio própria (AutoDJ). O portal não precisa de servidor de streaming: as músicas enviadas em
 * Painel › Rádio tocam em sequência, e o relógio do servidor decide qual faixa (e em que segundo)
 * está "no ar". Todo ouvinte recebe a mesma faixa no mesmo ponto, como numa rádio de verdade.
 * A lista que toca é a do programa no ar (se a grade apontar uma lista), senão a lista padrão,
 * senão todas as músicas ativas.
 */
final class AutoDj
{
    public static function mode(): string
    {
        return setting('radio.mode') === 'autodj' ? 'autodj' : 'stream';
    }

    public static function isOn(): bool
    {
        $live = LiveMedia::radioLive();
        if ($live && $live['kind'] === 'gravacao') {
            return true;
        }
        // ao vivo por YouTube ou por link: o AutoDJ fica de lado enquanto durar
        if ($live) {
            return false;
        }

        return self::mode() === 'autodj';
    }

    /** Há ao menos uma música tocável? */
    public static function available(): bool
    {
        return RadioTrack::query()->where('active', true)->where('duration', '>', 0)->exists();
    }

    /** Lista de reprodução em uso agora (id) ou null para "todas as músicas". */
    public static function playlistId(): ?int
    {
        $air = LiveMedia::radioOnAir();
        $id = (int) ($air['playlist'] ?? 0) ?: (int) setting('radio.playlist');

        return $id > 0 && RadioPlaylist::whereKey($id)->exists() ? $id : null;
    }

    /**
     * Fila na ordem em que toca.
     *
     * @return list<RadioTrack>
     */
    public static function queue(?int $playlistId = null, ?\DateTimeInterface $day = null): array
    {
        $playlist = $playlistId ? RadioPlaylist::find($playlistId) : null;
        $tracks = $playlist
            ? $playlist->tracks()->where('radio_tracks.active', true)->where('radio_tracks.duration', '>', 0)->get()
            : RadioTrack::query()->where('active', true)->where('duration', '>', 0)->orderBy('id')->get();
        $list = $tracks->all();
        if ($playlist?->shuffle || (! $playlist && setting('radio.shuffle'))) {
            // embaralha igual para todos, uma ordem por dia (muda à meia-noite)
            $seed = ($day ?? now())->format('Y-m-d');
            usort($list, fn ($a, $b) => crc32($seed.'|'.$a->id) <=> crc32($seed.'|'.$b->id));
        }

        return $list;
    }

    /**
     * O que está tocando agora.
     *
     * @return array{track: RadioTrack, offset: int, remaining: int, next: ?RadioTrack, playlist: ?int}|null
     */
    public static function now(?\DateTimeInterface $at = null): ?array
    {
        $at = $at ?? now();
        $playlist = self::playlistId();
        $queue = self::queue($playlist, $at);
        $total = array_sum(array_map(fn (RadioTrack $t) => $t->duration, $queue));
        if ($queue === [] || $total <= 0) {
            return null;
        }
        $seconds = ((int) $at->format('G')) * 3600 + ((int) $at->format('i')) * 60 + (int) $at->format('s');
        $pos = $seconds % $total;
        foreach ($queue as $i => $track) {
            if ($pos < $track->duration) {
                return ['track' => $track, 'offset' => $pos, 'remaining' => $track->duration - $pos, 'next' => $queue[($i + 1) % count($queue)], 'playlist' => $playlist];
            }
            $pos -= $track->duration;
        }

        return null;
    }
}
