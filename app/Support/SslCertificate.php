<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Certificado de segurança (https) do site: lê o certificado que o servidor está entregando, mostra
 * emissor e vencimento, e diz como a renovação automática funciona em cada tipo de instalação:
 *  - VPS (instalar.sh): Let's Encrypt renovado pelo certbot (agendador + cron), Nginx recarregado sozinho;
 *  - Hostinger (hPanel): SSL grátis (Let's Encrypt) renovado pela própria Hostinger;
 *  - hospedagem cPanel: AutoSSL da própria hospedagem renova sozinho;
 *  - Cloudflare/outros: o certificado é da Cloudflare ou do provedor, que renova sozinho.
 */
final class SslCertificate
{
    /** Pedido de "Renovar agora" que o cron da VPS (root) atende em até 5 minutos. */
    public static function requestFile(): string
    {
        return storage_path('app/private/ssl-renovar');
    }

    public static function logFile(): string
    {
        return storage_path('logs/ssl.log');
    }

    /** A VPS tem a renovação do instalar.sh (cron do certbot)? */
    public static function vpsRenewal(): bool
    {
        return @is_file('/etc/cron.d/portal-ssl');
    }

    public static function host(): ?string
    {
        $url = trim((string) (setting('site.url') ?: config('app.url')));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host !== '' && ! in_array($host, ['localhost', '127.0.0.1', '::1'], true) && ! str_ends_with($host, '.test') && ! str_ends_with($host, '.local') ? $host : null;
    }

    /**
     * @return array{host: ?string, ok: bool, valid: bool, issuer: ?string, expires_at: ?Carbon, days: ?int, names: list<string>, error: ?string, renewal: string, auto: bool}
     */
    public static function info(bool $fresh = false): array
    {
        $host = self::host();
        $key = 'ssl.info.'.md5((string) $host);
        if (! $fresh && is_array($c = Cache::get($key))) {
            $c['expires_at'] = $c['expires_at'] ? Carbon::parse($c['expires_at'])->timezone(config('app.timezone')) : null;
            $c['days'] = $c['expires_at'] ? (int) floor(now()->diffInDays($c['expires_at'], false)) : null;

            return $c;
        }
        $out = ['host' => $host, 'ok' => false, 'valid' => false, 'issuer' => null, 'expires_at' => null, 'days' => null, 'names' => [], 'error' => null] + self::renewal();
        if ($host === null) {
            $out['error'] = 'Endereço local: o certificado só existe com o domínio próprio no ar.';

            return $out;
        }
        try {
            $cert = self::fetch($host, false);
            if ($cert === null) {
                $out['error'] = 'O site não respondeu em https (porta 443). Ative o certificado.';
            } else {
                $x = function_exists('openssl_x509_parse') ? (openssl_x509_parse($cert) ?: []) : [];
                $out['ok'] = true;
                $out['issuer'] = (string) ($x['issuer']['O'] ?? $x['issuer']['CN'] ?? '');
                $out['expires_at'] = isset($x['validTo_time_t']) ? Carbon::createFromTimestamp((int) $x['validTo_time_t'])->timezone(config('app.timezone')) : null;
                $out['days'] = $out['expires_at'] ? (int) floor(now()->diffInDays($out['expires_at'], false)) : null;
                preg_match_all('/DNS:([^,\s]+)/', (string) ($x['extensions']['subjectAltName'] ?? ''), $m);
                $out['names'] = $m[1];
                // confere a cadeia e o nome como o navegador confere
                $out['valid'] = self::fetch($host, true) !== null;
                if (! $out['valid']) {
                    $out['error'] = 'O navegador não confia neste certificado (vencido, autoassinado ou de outro domínio).';
                }
            }
        } catch (Throwable $e) {
            $out['error'] = 'Não foi possível conferir: '.$e->getMessage();
        }
        $cache = $out;
        $cache['expires_at'] = $out['expires_at']?->toIso8601String();
        Cache::put($key, $cache, now()->addHours($out['ok'] ? 6 : 1));

        return $out;
    }

    /** @return array{renewal: string, auto: bool} */
    public static function renewal(): array
    {
        $env = ServerMonitor::environment()['type'];

        return match (true) {
            self::vpsRenewal() => ['renewal' => 'Automática na VPS: Let\'s Encrypt renovado pelo certbot duas vezes por dia (só quando faltam 30 dias), com o Nginx recarregado sozinho.', 'auto' => true],
            str_contains($env, 'hPanel') => ['renewal' => 'Automática pela Hostinger (certificado grátis Let\'s Encrypt, renovado sozinho). Se o cadeado sumir, abra hPanel › Segurança › SSL e clique em Instalar; ligue também "Forçar HTTPS".', 'auto' => true],
            str_contains($env, 'cPanel') => ['renewal' => 'Automática pela hospedagem (AutoSSL do cPanel). Se vencer, abra SSL/TLS Status no cPanel e clique em Run AutoSSL.', 'auto' => true],
            str_contains($env, 'local') => ['renewal' => 'Não se aplica no computador local.', 'auto' => false],
            default => ['renewal' => 'Não encontrei a renovação automática do instalador neste servidor. Na VPS rode: sudo bash instalar.sh --ssl (emite o certificado e liga a renovação). Se o site usa Cloudflare, ela renova sozinha.', 'auto' => false],
        };
    }

    public static function requestRenewal(): void
    {
        @mkdir(dirname(self::requestFile()), 0750, true);
        file_put_contents(self::requestFile(), now()->toIso8601String());
        Settings::set(['ssl.last_request' => now()->toIso8601String()]);
        Cache::forget('ssl.info.'.md5((string) self::host()));
    }

    /** @return list<string> */
    public static function log(int $lines = 12): array
    {
        $f = self::logFile();
        if (! is_file($f)) {
            return [];
        }
        $all = preg_split('/\R/', trim((string) @file_get_contents($f, false, null, max(0, (int) filesize($f) - 20000)))) ?: [];

        return array_slice(array_values(array_filter($all, fn ($l) => trim($l) !== '')), -$lines);
    }

    /** Lê o certificado entregue pelo servidor. @return \OpenSSLCertificate|null */
    private static function fetch(string $host, bool $verify): mixed
    {
        $ctx = stream_context_create(['ssl' => [
            'capture_peer_cert' => true, 'verify_peer' => $verify, 'verify_peer_name' => $verify,
            'allow_self_signed' => ! $verify, 'SNI_enabled' => true, 'peer_name' => $host,
        ]]);
        if (! function_exists('stream_socket_client')) {
            return null;
        }
        $conn = @stream_socket_client('ssl://'.$host.':443', $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $ctx);
        if (! $conn) {
            return null;
        }
        $params = stream_context_get_params($conn);
        fclose($conn);

        return $params['options']['ssl']['peer_certificate'] ?? null;
    }
}
