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
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.activity.index', [
            'logs' => ActivityLog::with('user')->when($request->query('usuario'), fn ($q, $u) => $q->where('user_id', (int) $u))->latest('id')->paginate(50)->withQueryString(),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
