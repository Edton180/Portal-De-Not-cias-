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
            $type = (string) $request->query('tipo', 'imagem');
            $q->where('mime', $type === 'video' ? 'like' : 'not like', 'video/%');

            return response()->json($q->limit(60)->get()->map(fn (Media $m) => $this->json($m)));
        }

        return view('admin.media.index', ['items' => $q->paginate(48)->withQueryString()]);
    }

    public function store(Request $request, MediaService $media): JsonResponse|RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'extensions:jpg,jpeg,jfif,png,webp,gif,bmp,avif,heic,heif,tif,tiff,mp4,m4v,webm,mov,ogv', 'max:'.max((int) config('portal.upload_max_kb'), (int) config('portal.video_max_mb') * 1024)],
            'alt' => ['nullable', 'string', 'max:255'],
            'credit' => ['nullable', 'string', 'max:150'],
        ], [], ['files.*' => 'imagem']);

        $saved = [];
        try {
            foreach ($request->file('files') as $file) {
                $saved[] = $media->store($file, $request->user(), $request->input('alt'), $request->input('credit'), '', true);
            }
        } catch (\RuntimeException $e) {
            return $request->wantsJson() ? response()->json(['message' => $e->getMessage()], 422) : back()->withErrors(['files' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json($this->json($saved[0]));
        }

        return back()->with('success', count($saved).' arquivo(s) enviado(s).');
    }

    /** @return array<string, mixed> */
    private function json(Media $m): array
    {
        return [
            'id' => $m->id, 'path' => $m->path, 'alt' => $m->alt, 'credit' => $m->credit,
            'type' => $m->isVideo() ? 'video' : 'image',
            'url' => $m->url('large'),
            'thumb' => $m->isVideo() ? $m->posterUrl('thumb') : $m->url('thumb'),
            'poster' => $m->isVideo() ? $m->posterUrl('large') : null,
            'width' => $m->width, 'height' => $m->height,
        ];
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $this->authorizeOwner($request, $media);
        $media->update($request->validate(['alt' => ['nullable', 'string', 'max:255'], 'credit' => ['nullable', 'string', 'max:150']]));

        return back()->with('success', 'Imagem atualizada.');
    }

    public function destroy(Request $request, Media $media, MediaService $service): RedirectResponse
    {
        $this->authorizeOwner($request, $media);
        // logo, ícone e imagem padrão do portal não podem sumir por engano (o ícone da aba e a marca do site quebrariam)
        foreach (['site.logo', 'site.logo_footer', 'site.favicon', 'site.marca_foto', 'seo.og_image'] as $key) {
            if ((string) setting($key) !== '' && ltrim((string) setting($key), '/') === ltrim((string) $media->path, '/')) {
                return back()->with('error', 'Esta imagem é o logo ou o ícone do portal (em uso em Configurações › Logo e ícone). Troque lá antes de excluir.');
            }
        }
        $service->delete($media);

        return back()->with('success', 'Imagem excluída.');
    }

    /** Excluir do editor: acha o arquivo da biblioteca pela URL que está no texto (qualquer tamanho). */
    public function destroyByUrl(Request $request, MediaService $service): JsonResponse
    {
        $src = (string) $request->validate(['src' => ['required', 'string', 'max:500']])['src'];
        $path = rawurldecode((string) parse_url($src, PHP_URL_PATH));
        if (! preg_match('~(?:^|/)uploads/(.+)$~', $path, $m) || str_contains($m[1], '..')) {
            return response()->json(['erro' => 'Esta imagem não está na biblioteca do portal.'], 422);
        }
        $rel = $m[1];
        $stem = (string) preg_replace('/-(?:large|medium|small|thumb|thumbnail|xl|card|hero)$/', '', pathinfo($rel, PATHINFO_FILENAME));
        $media = Media::query()->where('path', 'like', '%'.addcslashes($stem, '%_\\').'%')->get()
            ->first(fn (Media $x) => ltrim($x->path, '/') === ltrim($rel, '/') || in_array(ltrim($rel, '/'), array_map(fn ($p) => ltrim((string) $p, '/'), array_values((array) $x->sizes)), true));
        if (! $media) {
            return response()->json(['erro' => 'Não achei esta imagem na biblioteca. Use "Retirar da matéria".'], 404);
        }
        $user = $request->user();
        abort_unless($user->hasPermission('posts.edit_all') || (int) $media->user_id === (int) $user->id, 403, 'Você só pode excluir arquivos que você enviou.');
        foreach (['site.logo', 'site.logo_footer', 'site.favicon', 'site.marca_foto', 'seo.og_image'] as $key) {
            if ((string) setting($key) !== '' && ltrim((string) setting($key), '/') === ltrim((string) $media->path, '/')) {
                return response()->json(['erro' => 'Esta imagem é o logo ou o ícone do portal. Troque em Configurações › Logo e ícone antes de excluir.'], 422);
            }
        }
        $service->delete($media);

        return response()->json(['ok' => true]);
    }

    /** Quem não edita todas as notícias só altera ou apaga os arquivos que enviou. */
    private function authorizeOwner(Request $request, Media $media): void
    {
        $user = $request->user();
        abort_unless($user->hasPermission('posts.edit_all') || (int) $media->user_id === (int) $user->id, 403, 'Você só pode alterar arquivos que você enviou.');
    }
}
