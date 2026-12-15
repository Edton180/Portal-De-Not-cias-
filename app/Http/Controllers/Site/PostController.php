<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Site;

use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Services\AdService;
use App\Services\ContentRenderer;
use App\Services\NewsFeed;
use App\Services\ViewCounter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function show(string $category, string $slug, NewsFeed $feed, ContentRenderer $renderer, ViewCounter $counter, AdService $ads): View|RedirectResponse
    {
        $post = $this->find($slug);

        // endereço antigo (a editoria mudou): leva para o atual, sem perder o Google
        if (($post->category?->slug ?? 'noticias') !== $category) {
            return redirect()->to($post->url(), 301);
        }

        $counter->hit($post);
        if ($post->semAnuncios()) {
            $ads->disableForPage();
        }

        $related = $feed->related($post, max(0, (int) setting('post.related_count', 4)));
        $readAlso = (bool) setting('post.read_also', true) ? $related->first() : null;
        $comments = $post->allow_comments && setting('comments.mode') === 'native'
            ? $post->comments()->whereNull('parent_id')->where('status', 'approved')->with('replies')->latest()->limit(100)->get()
            : collect();

        return view('site.post', [
            'post' => $post,
            'body' => $renderer->render($post, $readAlso),
            'related' => $readAlso ? $related->slice(1)->values()->concat([$readAlso])->take($related->count()) : $related,
            'comments' => $comments,
            'liveUpdates' => $post->type === PostType::Live ? $post->liveUpdates()->with('user')->limit(200)->get() : collect(),
            'mostRead' => $feed->mostRead(5),
        ]);
    }

    /** Link curto copiável: /n/{id} leva à matéria. */
    public function short(int $id): RedirectResponse
    {
        $post = Post::published()->with('category')->findOrFail($id);

        return redirect()->to($post->url(), 301);
    }

    /** Novas atualizações da cobertura ao vivo, buscadas pela página a cada 30 segundos. */
    public function liveUpdates(string $category, string $slug, Request $request): JsonResponse
    {
        $post = $this->find($slug);
        $after = (int) $request->query('depois', 0);
        $items = $post->liveUpdates()->where('id', '>', $after)->with('user')->limit(50)->get();

        return response()->json([
            'html' => $items->map(fn ($u) => view('site.partials.live-update', ['u' => $u])->render())->implode(''),
            'last' => (int) ($items->max('id') ?? $after),
        ]);
    }

    public function comment(string $category, string $slug, Request $request): RedirectResponse
    {
        $post = $this->find($slug);
        abort_unless($post->allow_comments && setting('comments.mode') === 'native', 403);

        // armadilhas contra robôs: campo escondido e formulário enviado rápido demais
        if ($request->filled('website') || (time() - (int) $request->input('t', 0)) < 3) {
            return back()->with('status', 'Comentário recebido.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150'],
            'body' => ['required', 'string', 'min:3', 'max:3000'],
            'parent_id' => ['nullable', 'integer'],
            'accept' => ['accepted'],
        ], [], ['name' => 'nome', 'body' => 'comentário', 'accept' => 'aceite dos termos']);

        $parent = isset($data['parent_id']) ? $post->comments()->whereKey($data['parent_id'])->where('status', 'approved')->first() : null;

        $approved = setting('comments.moderation') === 'first'
            && Comment::where('email', $data['email'])->where('ip_hash', hash('sha256', (string) $request->ip().config('app.key')))->where('status', 'approved')->exists();

        $post->comments()->create([
            'parent_id' => $parent?->id,
            'name' => strip_tags($data['name']),
            'email' => $data['email'],
            'body' => strip_tags($data['body']),
            'status' => $approved ? 'approved' : 'pending',
            'ip_hash' => hash('sha256', (string) $request->ip().config('app.key')),
        ]);

        return redirect()->to($post->url().'#comentarios')->with('status', $approved
            ? 'Comentário publicado. Obrigado por participar!'
            : 'Comentário recebido. Ele aparece aqui depois de aprovado pela moderação.');
    }

    private function find(string $slug): Post
    {
        $post = Post::where('slug', $slug)->with(['category', 'author', 'tags'])->first();
        // pré-visualização: quem está logado no painel e pode editar vê a notícia antes de publicar
        if ($post && ! $post->isVisible()) {
            $user = auth()->user();
            abort_unless($user && $user->can('update', $post), 404);
        }
        abort_if($post === null, 404);

        return $post;
    }
}
