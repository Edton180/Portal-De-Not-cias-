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

/** Verificação em duas etapas (TOTP, RFC 6238), compatível com Google Authenticator, Microsoft Authenticator, Authy e similares. */
class Totp
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function novoSegredo(): string
    {
        return self::base32(random_bytes(20));
    }

    public static function codigo(string $segredo, ?int $agora = null): string
    {
        return self::codigoDoPasso($segredo, intdiv($agora ?? time(), 30));
    }

    /** Confere o código de 6 dígitos (aceita 30 s antes e depois) e não deixa o mesmo código ser usado duas vezes. */
    public static function confere(string $segredo, string $codigo, int|string $quem, ?int $agora = null): bool
    {
        $codigo = preg_replace('/\D+/', '', $codigo) ?? '';
        if (strlen($codigo) !== 6) {
            return false;
        }
        $passo = intdiv($agora ?? time(), 30);
        for ($d = -1; $d <= 1; $d++) {
            if (hash_equals(self::codigoDoPasso($segredo, $passo + $d), $codigo)) {
                return Cache::add('2fa.usado.'.$quem.'.'.($passo + $d), 1, 120);
            }
        }

        return false;
    }

    public static function uri(string $segredo, string $conta, string $emissor): string
    {
        return 'otpauth://totp/'.rawurlencode($emissor.':'.$conta).'?secret='.$segredo.'&issuer='.rawurlencode($emissor).'&algorithm=SHA1&digits=6&period=30';
    }

    /** @return list<string> */
    public static function codigosDeRecuperacao(int $quantos = 8): array
    {
        $out = [];
        for ($i = 0; $i < $quantos; $i++) {
            $out[] = strtolower(bin2hex(random_bytes(3))).'-'.strtolower(bin2hex(random_bytes(3)));
        }

        return $out;
    }

    private static function codigoDoPasso(string $segredo, int $passo): string
    {
        $chave = self::deBase32($segredo);
        $hash = hash_hmac('sha1', pack('N2', 0, $passo), $chave, true);
        $o = ord($hash[19]) & 0x0F;
        $n = ((ord($hash[$o]) & 0x7F) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);

        return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32(string $bin): string
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $grupo) {
            $out .= self::ALFABETO[bindec(str_pad($grupo, 5, '0'))];
        }

        return $out;
    }

    private static function deBase32(string $texto): string
    {
        $bits = '';
        foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $texto) ?? '')) as $c) {
            $bits .= str_pad(decbin((int) strpos(self::ALFABETO, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
