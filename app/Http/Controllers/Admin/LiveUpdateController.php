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
use App\Models\LiveUpdate;
use App\Models\Post;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Atualizações da cobertura ao vivo, publicadas na hora e mostradas no topo da matéria. */
class LiveUpdateController extends Controller
{
    public function store(Request $request, Post $post, MediaService $media): RedirectResponse
    {
        $this->authorize('update', $post);
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
        ]);
        $path = $request->hasFile('image') ? $media->store($request->file('image'), $request->user())->path : null;
        $post->liveUpdates()->create([
            'user_id' => $request->user()->id,
            'title' => $data['title'] ?? null,
            'body' => strip_tags($data['body']),
            'image_path' => $path,
            'is_pinned' => $request->boolean('is_pinned'),
        ]);
        $post->touch();

        return redirect()->to(route('admin.posts.edit', $post).'#ao-vivo')->with('success', 'Atualização publicada na cobertura ao vivo.');
    }

    public function pin(LiveUpdate $liveUpdate): RedirectResponse
    {
        $this->authorize('update', $liveUpdate->post);
        $liveUpdate->update(['is_pinned' => ! $liveUpdate->is_pinned]);

        return redirect()->to(route('admin.posts.edit', $liveUpdate->post_id).'#ao-vivo');
    }

    public function destroy(LiveUpdate $liveUpdate): RedirectResponse
    {
        $this->authorize('update', $liveUpdate->post);
        $postId = $liveUpdate->post_id;
        $liveUpdate->delete();

        return redirect()->to(route('admin.posts.edit', $postId).'#ao-vivo')->with('success', 'Atualização removida.');
    }
}
