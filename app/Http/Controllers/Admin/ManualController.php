<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** Manual do sistema dentro do painel: explica cada tela, botão e configuração. Visível a todo usuário do painel. */
class ManualController extends Controller
{
    public function index(): View
    {
        return view('admin.manual.index');
    }
}
