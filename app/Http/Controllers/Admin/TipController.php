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
use App\Models\NewsTip;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sugestões de pauta enviadas pelos leitores ("Envie sua notícia"). */
class TipController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status');

        return view('admin.tips.index', [
            'tips' => NewsTip::when(array_key_exists($status, NewsTip::STATUSES), fn ($q) => $q->where('status', $status))->latest()->paginate(40)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(NewsTip $tip): View
    {
        return view('admin.tips.show', ['tip' => $tip]);
    }

    public function update(Request $request, NewsTip $tip): RedirectResponse
    {
        $tip->update($request->validate(['status' => ['required', Rule::in(array_keys(NewsTip::STATUSES))]]));

        return back()->with('success', 'Situação atualizada.');
    }

    public function download(NewsTip $tip): StreamedResponse
    {
        abort_unless($tip->attachment_path && Storage::disk('tips')->exists($tip->attachment_path), 404);

        return Storage::disk('tips')->download($tip->attachment_path, $tip->attachment_name ?: basename($tip->attachment_path));
    }

    public function destroy(NewsTip $tip): RedirectResponse
    {
        if ($tip->attachment_path) {
            Storage::disk('tips')->delete($tip->attachment_path);
        }
        $tip->delete();

        return redirect()->route('admin.tips.index')->with('success', 'Sugestão excluída.');
    }
}
