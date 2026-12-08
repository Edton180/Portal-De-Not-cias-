<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\UriInterface;
use RuntimeException;

/**
 * Impede que os importadores (fontes, adicionar em massa, imagens) busquem endereços da rede interna
 * do servidor, como 127.0.0.1, 10.x, 192.168.x ou 169.254.169.254, inclusive por redirecionamento.
 */
class UrlGuard
{
    public static function isPublic(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            return false;
        }
        $host = trim($parts['host'], '[]');
        if (in_array(strtolower($host), ['localhost', 'localhost.localdomain'], true) || str_ends_with(strtolower($host), '.localhost')) {
            return false;
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (function_exists('gethostbynamel') ? (@gethostbynamel($host) ?: []) : []);
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    public static function assertPublic(string $url): void
    {
        if (! self::isPublic($url)) {
            throw new RuntimeException('Endereço não permitido: aponta para a rede interna do servidor.');
        }
    }

    /** Cliente HTTP que confere o endereço inicial e cada redirecionamento. */
    public static function http(string $url, int $timeout = 20): PendingRequest
    {
        self::assertPublic($url);

        return Http::timeout($timeout)->connectTimeout(min(10, $timeout))->withOptions([
            'allow_redirects' => [
                'max' => 5,
                'protocols' => ['http', 'https'],
                'on_redirect' => function ($request, $response, UriInterface $uri): void {
                    self::assertPublic((string) $uri);
                },
            ],
        ]);
    }
}
