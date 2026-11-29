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
use App\Mail\NewsletterDigest;
use App\Models\ActivityLog;
use App\Models\NewsletterSubscriber;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterController extends Controller
{
    public function index(Request $request): View
    {
        $q = NewsletterSubscriber::latest();
        if ($term = trim((string) $request->query('q'))) {
            $q->where('email', 'like', "%{$term}%");
        }

        return view('admin.newsletter.index', [
            'subscribers' => $q->paginate(50)->withQueryString(),
            'active' => NewsletterSubscriber::active()->count(),
            'pending' => NewsletterSubscriber::whereNull('confirmed_at')->count(),
            'recent' => Post::query()->latestPublished()->limit(30)->get(['id', 'title', 'published_at']),
        ]);
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['E-mail', 'Nome', 'Situação', 'Inscrito em'], ';');
            NewsletterSubscriber::orderBy('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $s) {
                    fputcsv($out, [$s->email, $s->name, $s->situation(), $s->created_at->format('d/m/Y H:i')], ';');
                }
            });
            fclose($out);
        }, 'newsletter-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Envia (pela fila) um resumo com as notícias escolhidas para todos os inscritos confirmados. */
    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'posts' => ['required', 'array', 'min:1', 'max:15'],
            'posts.*' => ['integer', 'exists:posts,id'],
        ], [], ['subject' => 'assunto', 'posts' => 'notícias']);

        $posts = Post::with('category')->whereIn('id', $data['posts'])->get()->sortBy(fn ($p) => array_search($p->id, $data['posts']))->values();
        $n = 0;
        NewsletterSubscriber::active()->orderBy('id')->chunk(200, function ($subs) use ($data, $posts, &$n) {
            foreach ($subs as $sub) {
                Mail::to($sub->email)->queue(new NewsletterDigest($sub, $data['subject'], $data['intro'] ?? null, $posts));
                $n++;
            }
        });
        ActivityLog::record('newsletter', "Enviou a newsletter \"{$data['subject']}\" para {$n} inscrito(s)");

        return back()->with('success', "Newsletter colocada na fila para {$n} inscrito(s). O envio acontece em segundo plano.");
    }

    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('success', 'Inscrito removido.');
    }
}
