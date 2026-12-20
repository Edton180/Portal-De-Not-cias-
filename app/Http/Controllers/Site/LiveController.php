<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\AutoDj;
use App\Support\LiveMedia;
use App\Support\RadioNowPlaying;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

/** Páginas da rádio online e da TV ao vivo. Se a função não está ativa, a página não existe (404). */
class LiveController extends Controller
{
    public function radio(): View
    {
        abort_unless(LiveMedia::radioOn(), 404);

        return view('site.live.radio', ['week' => LiveMedia::radioWeek(), 'onAir' => LiveMedia::radioOnAir(), 'now' => LiveMedia::radioNow(), 'next' => LiveMedia::radioNext()]);
    }

    /** Dados que o player atualiza sozinho: música tocando, programa no ar e o próximo. */
    public function radioNow(): JsonResponse
    {
        abort_unless(LiveMedia::radioOn(), 404);
        $air = LiveMedia::radioOnAir();
        $next = LiveMedia::radioNext();

        $auto = AutoDj::isOn() ? AutoDj::now() : null;
        $track = $auto ? [
            'id' => $auto['track']->id, 'url' => $auto['track']->url(), 'offset' => $auto['offset'], 'duration' => $auto['track']->duration,
            'next' => $auto['next'] && $auto['next']->id !== $auto['track']->id ? $auto['next']->url() : null,
        ] : null;

        return response()->json([
            'mode' => AutoDj::mode(),
            'track' => $track,
            'song' => $auto ? ['title' => $auto['track']->title, 'artist' => (string) $auto['track']->artist, 'art' => null] : RadioNowPlaying::current(),
            'program' => LiveMedia::radioNow(),
            'host' => $air['host'] ?? '',
            'live' => (bool) ($air['live'] ?? false),
            'logo' => LiveMedia::radioLive()['logo'] ?? null,
            'next' => $next ? ['name' => $next['name'], 'when' => $next['when']] : null,
        ])->header('Cache-Control', 'no-store');
    }

    /** Janela pequena só com o player: o áudio continua enquanto o leitor navega no site. */
    public function radioWindow(): View
    {
        abort_unless(LiveMedia::radioOn(), 404);

        return view('site.live.radio-window');
    }

    public function tv(): View
    {
        abort_unless(LiveMedia::tvOn(), 404);

        return view('site.live.tv', ['schedule' => LiveMedia::scheduleRows((string) setting('tv.schedule')), 'now' => LiveMedia::tvNow()]);
    }
}
