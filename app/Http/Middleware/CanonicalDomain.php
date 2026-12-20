<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Leva o leitor para o endereço principal do site (Configurações › Domínio): com ou sem www e com https,
 * conforme cadastrado. Um único endereço evita conteúdo duplicado no Google. Redirecionamento 301.
 */
class CanonicalDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        // ads.txt e app-ads.txt são lidos por robôs de anúncio (Google AdSense) em qualquer endereço do site: respondem direto, sem redirecionar
        if ($request->is('ads.txt', 'app-ads.txt')) {
            return $next($request);
        }
        if (! in_array($request->method(), ['GET', 'HEAD'], true) || ! setting('site.canonical_redirect')) {
            return $next($request);
        }
        $main = parse_url(trim((string) setting('site.url')));
        $host = strtolower((string) ($main['host'] ?? ''));
        $current = strtolower($request->getHost());
        // nunca redireciona acessos locais (manutenção pelo próprio servidor)
        if ($host === '' || in_array($current, ['localhost', '127.0.0.1', '::1'], true) || $request->is('install*')) {
            return $next($request);
        }
        $scheme = setting('site.force_https') ? 'https' : (string) ($main['scheme'] ?? $request->getScheme());
        // atrás de Cloudflare ou proxy o PHP pode ver "http" mesmo com https: confia no cabeçalho do proxy
        $forwarded = strtolower((string) $request->headers->get('X-Forwarded-Proto', ''));
        $actual = $forwarded !== '' ? explode(',', $forwarded)[0] : $request->getScheme();
        if ($current !== $host || ($scheme === 'https' && trim($actual) !== 'https')) {
            $port = isset($main['port']) ? ':'.$main['port'] : '';

            return redirect()->away($scheme.'://'.$host.$port.$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
