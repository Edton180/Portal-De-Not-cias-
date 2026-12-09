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
use App\Support\LiveMedia;
use Illuminate\Contracts\View\View;

/** Páginas da rádio online e da TV ao vivo. Se a função não está ativa, a página não existe (404). */
class LiveController extends Controller
{
    public function radio(): View
    {
        abort_unless(LiveMedia::radioOn(), 404);

        return view('site.live.radio', ['schedule' => LiveMedia::scheduleRows((string) setting('radio.schedule')), 'now' => LiveMedia::radioNow()]);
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
