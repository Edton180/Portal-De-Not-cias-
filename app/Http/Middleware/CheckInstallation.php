<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Middleware;

use App\Support\Installation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Antes da instalação toda página leva ao instalador; depois, o instalador fica fechado. */
class CheckInstallation
{
    public function handle(Request $request, Closure $next): Response
    {
        $installer = $request->is('install') || $request->is('install/*');

        if (! Installation::isComplete() && ! $installer) {
            return redirect()->route('install.show');
        }
        if (Installation::isComplete() && $installer) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
