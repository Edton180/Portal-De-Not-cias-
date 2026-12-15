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
 * Duração de uma música no servidor, para quando o navegador não conseguir ler.
 * Usa o ffprobe se existir; senão lê o cabeçalho do MP3 e do WAV. Devolve null se não souber.
 */
final class AudioDuration
{
    public static function seconds(string $path, string $ext): ?float
    {
        $d = self::ffprobe($path);
        if ($d === null) {
            $d = match (strtolower($ext)) {
                'mp3' => self::mp3($path),
                'wav' => self::wav($path),
                default => null,
            };
        }

        return $d !== null && $d >= 1 && $d <= 14400 ? $d : null;
    }

    private static function ffprobe(string $path): ?float
    {
        if (! function_exists('proc_open') || str_contains((string) ini_get('disable_functions'), 'proc_open')) {
            return null;
        }
        foreach (['ffprobe'] as $bin) {
            $p = @proc_open([$bin, '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=nw=1:nk=1', $path], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (! is_resource($p)) {
                continue;
            }
            $out = trim((string) stream_get_contents($pipes[1]));
            @fclose($pipes[1]);
            @fclose($pipes[2]);
            proc_close($p);
            if (is_numeric($out) && (float) $out > 0) {
                return (float) $out;
            }
        }

        return null;
    }

    public static function mp3(string $path): ?float
    {
        $h = @fopen($path, 'rb');
        if (! $h) {
            return null;
        }
        $size = (int) filesize($path);
        $head = (string) fread($h, 10);
        $start = 0;
        if (strncmp($head, 'ID3', 3) === 0 && strlen($head) === 10) {
            $start = 10 + ((ord($head[6]) & 0x7F) << 21 | (ord($head[7]) & 0x7F) << 14 | (ord($head[8]) & 0x7F) << 7 | (ord($head[9]) & 0x7F));
        }
        fseek($h, $start);
        $buf = (string) fread($h, 8192);
        fclose($h);
        $len = strlen($buf);
        for ($i = 0; $i < $len - 4; $i++) {
            if (ord($buf[$i]) !== 0xFF || (ord($buf[$i + 1]) & 0xE0) !== 0xE0) {
                continue;
            }
            $b1 = ord($buf[$i + 1]);
            $b2 = ord($buf[$i + 2]);
            $b3 = ord($buf[$i + 3]);
            $ver = ($b1 >> 3) & 3;      // 3 = MPEG1, 2 = MPEG2, 0 = 2.5
            $layer = ($b1 >> 1) & 3;    // 1 = layer III
            $bitIdx = ($b2 >> 4) & 15;
            $srIdx = ($b2 >> 2) & 3;
            if ($ver === 1 || $layer !== 1 || $bitIdx === 0 || $bitIdx === 15 || $srIdx === 3) {
                continue;
            }
            $kbps = ($ver === 3 ? [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320] : [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160])[$bitIdx];
            $rate = [3 => [44100, 48000, 32000], 2 => [22050, 24000, 16000], 0 => [11025, 12000, 8000]][$ver][$srIdx];
            $mono = (($b3 >> 6) & 3) === 3;
            $samples = $ver === 3 ? 1152 : 576;
            // cabeçalho Xing/Info traz o total de quadros (MP3 de taxa variável)
            $off = $i + 4 + ($ver === 3 ? ($mono ? 17 : 32) : ($mono ? 9 : 17));
            $tag = substr($buf, $off, 4);
            if (($tag === 'Xing' || $tag === 'Info') && strlen($buf) >= $off + 12 && (ord($buf[$off + 7]) & 1)) {
                $frames = unpack('N', substr($buf, $off + 8, 4))[1];
                if ($frames > 0) {
                    return $frames * $samples / $rate;
                }
            }

            return max(0, $size - $start - $i) * 8 / ($kbps * 1000);
        }

        return null;
    }

    public static function wav(string $path): ?float
    {
        $h = @fopen($path, 'rb');
        if (! $h) {
            return null;
        }
        $head = (string) fread($h, 12);
        if (strlen($head) < 12 || ! str_starts_with($head, 'RIFF')) {
            fclose($h);

            return null;
        }
        $byteRate = 0;
        while (! feof($h)) {
            $chunk = (string) fread($h, 8);
            if (strlen($chunk) < 8) {
                break;
            }
            $id = substr($chunk, 0, 4);
            $sz = unpack('V', substr($chunk, 4, 4))[1];
            if ($id === 'fmt ') {
                $fmt = (string) fread($h, min($sz, 16));
                if (strlen($fmt) >= 12) {
                    $byteRate = unpack('V', substr($fmt, 8, 4))[1];
                }
                if ($sz > 16) {
                    fseek($h, $sz - 16, SEEK_CUR);
                }
            } elseif ($id === 'data') {
                fclose($h);

                return $byteRate > 0 ? $sz / $byteRate : null;
            } else {
                fseek($h, $sz + ($sz & 1), SEEK_CUR);
            }
        }
        fclose($h);

        return null;
    }
}
