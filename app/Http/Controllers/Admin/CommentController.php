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
use App\Models\Comment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        $q = Comment::with('post.category')->latest();
        if (array_key_exists($status, Comment::STATUSES)) {
            $q->where('status', $status);
        }

        return view('admin.comments.index', [
            'comments' => $q->paginate(40)->withQueryString(),
            'status' => $status,
            'counts' => Comment::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function update(Request $request, Comment $comment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:pending,approved,spam']]);
        $comment->update($data);

        return back()->with('success', 'Comentário '.mb_strtolower(Comment::STATUSES[$data['status']]).'.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer'], 'action' => ['required', 'in:approved,spam,pending,delete']]);
        $q = Comment::whereIn('id', $data['ids']);
        $n = $data['action'] === 'delete' ? $q->delete() : $q->update(['status' => $data['action']]);

        return back()->with('success', "{$n} comentário(s) atualizado(s).");
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return back()->with('success', 'Comentário excluído.');
    }
}
