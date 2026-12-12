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
use App\Mail\NewsletterConfirmation;
use App\Models\NewsletterSubscriber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Newsletter com confirmação por e-mail (dupla confirmação) e cancelamento em um clique. */
class NewsletterController extends Controller
{
    public function subscribe(Request $request): RedirectResponse
    {
        abort_unless((bool) setting('newsletter.enabled', true), 404);
        if ($request->filled('website')) {
            return back()->with('newsletter', 'Quase lá! Confira seu e-mail.');
        }
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        $sub = NewsletterSubscriber::firstOrNew(['email' => mb_strtolower($data['email'])]);
        $sub->name = $data['name'] ?? $sub->name;
        $sub->token = $sub->token ?: Str::random(48);
        if ($sub->unsubscribed_at !== null) {
            // Quem cancelou precisa confirmar de novo: ninguém reinscreve outra pessoa sem ela saber.
            $sub->confirmed_at = null;
        }
        $sub->unsubscribed_at = null;
        $sub->save();

        if ($sub->confirmed_at === null) {
            Mail::to($sub->email)->queue(new NewsletterConfirmation($sub));
        }

        return back()->with('newsletter', 'Quase lá! Enviamos um link de confirmação para '.$sub->email.'.');
    }

    public function confirm(string $token): View
    {
        $sub = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $sub->update(['confirmed_at' => $sub->confirmed_at ?? now(), 'unsubscribed_at' => null]);

        return view('site.message', ['title' => 'Inscrição confirmada', 'text' => 'Pronto! Você vai receber as principais notícias no e-mail '.$sub->email.'.']);
    }

    public function unsubscribe(string $token): View
    {
        $sub = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $sub->update(['unsubscribed_at' => now()]);

        return view('site.message', ['title' => 'Inscrição cancelada', 'text' => 'Você não vai mais receber a newsletter. Se mudar de ideia, é só assinar de novo.']);
    }
}
