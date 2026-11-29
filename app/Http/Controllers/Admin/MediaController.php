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
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Biblioteca de imagens. Também atende o editor de notícias (envio e escolha de imagem). */
class MediaController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $q = Media::query()->latest('id');
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('original_name', 'like', "%{$term}%")->orWhere('alt', 'like', "%{$term}%"));
        }
        if ($request->wantsJson() || $request->query('json')) {
            return response()->json($q->limit(60)->get()->map(fn (Media $m) => [
                'id' => $m->id, 'path' => $m->path, 'thumb' => $m->url('thumb'), 'url' => $m->url('large'), 'alt' => $m->alt, 'credit' => $m->credit,
            ]));
        }

        return view('admin.media.index', ['items' => $q->paginate(48)->withQueryString()]);
    }

    public function store(Request $request, MediaService $media): JsonResponse|RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['image', 'max:'.config('portal.upload_max_kb')],
            'alt' => ['nullable', 'string', 'max:255'],
            'credit' => ['nullable', 'string', 'max:150'],
        ], [], ['files.*' => 'imagem']);

        $saved = [];
        try {
            foreach ($request->file('files') as $file) {
                $saved[] = $media->store($file, $request->user(), $request->input('alt'), $request->input('credit'));
            }
        } catch (\RuntimeException $e) {
            return $request->wantsJson() ? response()->json(['message' => $e->getMessage()], 422) : back()->withErrors(['files' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            $m = $saved[0];

            return response()->json(['id' => $m->id, 'path' => $m->path, 'url' => $m->url('large'), 'thumb' => $m->url('thumb'), 'alt' => $m->alt, 'credit' => $m->credit]);
        }

        return back()->with('success', count($saved).' imagem(ns) enviada(s).');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $media->update($request->validate(['alt' => ['nullable', 'string', 'max:255'], 'credit' => ['nullable', 'string', 'max:150']]));

        return back()->with('success', 'Imagem atualizada.');
    }

    public function destroy(Media $media, MediaService $service): RedirectResponse
    {
        $service->delete($media);

        return back()->with('success', 'Imagem excluída.');
    }
}
