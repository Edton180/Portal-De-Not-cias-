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
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Painel: só para usuários da redação com a conta ativa. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'Sua conta está desativada. Fale com o administrador do portal.']);
        }

        // último movimento da pessoa no painel (a cada minuto no máximo, para não pesar)
        if ($user->last_seen_at === null || $user->last_seen_at->diffInSeconds(now(), true) >= 60) {
            try {
                \App\Models\User::query()->whereKey($user->id)->toBase()->update(['last_seen_at' => now()]);
            } catch (\Throwable) {
            }
        }

        return $next($request);
    }
}
