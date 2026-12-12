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
 * Cabeçalhos de segurança. O painel recebe uma política de conteúdo rígida (só scripts do próprio
 * domínio). O site público precisa carregar redes de anúncio (AdSense, Ad Manager, Taboola...) e
 * incorporações (YouTube, TikTok, Instagram), por isso nele a política só bloqueia o site de ser
 * aberto dentro de outro e força https nos recursos.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        if ($request->isSecure()) {
            // Depois da primeira visita por https, o navegador não aceita mais abrir o site por http por 1 ano.
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if ($request->is('painel') || $request->is('painel/*') || $request->is('install') || $request->is('install/*') || $request->is('entrar')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            // páginas do painel e do login nunca ficam guardadas no navegador nem em proxies
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Content-Security-Policy', "default-src 'self'; object-src 'none'; img-src 'self' data: https: http:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-src 'self' https:; connect-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'self'");
        } else {
            // idioma de origem declarado também no cabeçalho: Chrome, Edge e Safari oferecem a tradução para qualquer língua
            $response->headers->set('Content-Language', str_replace('_', '-', app()->getLocale()));
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; upgrade-insecure-requests");
        }

        return $response;
    }
}
