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
use App\Models\Ad;
use App\Services\AdService;
use Illuminate\Http\RedirectResponse;

/** Clique no banner: conta e leva ao site do anunciante. */
class AdClickController extends Controller
{
    public function click(Ad $ad, AdService $ads): RedirectResponse
    {
        $url = (string) $ad->link_url;
        abort_unless(preg_match('#^https?://#i', $url) === 1, 404);
        $ads->countClick($ad);

        return redirect()->away($url);
    }
}
