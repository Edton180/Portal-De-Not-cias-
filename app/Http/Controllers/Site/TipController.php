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
use App\Models\NewsTip;
use App\Support\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** "Envie sua notícia": o leitor manda pauta, foto ou vídeo para a redação. */
class TipController extends Controller
{
    public function show(): View
    {
        abort_unless((bool) setting('tips.enabled', true), 404);

        return view('site.tip');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless((bool) setting('tips.enabled', true), 404);
        if ($request->filled('website')) {
            return back()->with('status', 'Sugestão enviada. Obrigado!');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:8000'],
            'location' => ['nullable', 'string', 'max:120'],
            'attachment' => ['nullable', 'file', 'max:51200', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm,pdf,mp3,m4a,ogg'],
            'allow_name' => ['nullable', 'boolean'],
            'accept' => ['accepted'],
        ], [], ['name' => 'nome', 'title' => 'assunto', 'message' => 'relato', 'attachment' => 'arquivo', 'accept' => 'aceite da política de privacidade']);

        $path = null;
        $original = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $original = mb_substr($file->getClientOriginalName(), 0, 200);
            $path = $file->storeAs(now()->format('Y/m'), Str::random(40).'.'.strtolower($file->extension()), 'tips');
        }

        $tip = NewsTip::create([
            'name' => strip_tags($data['name']),
            'email' => $data['email'] ?? null,
            'phone' => isset($data['phone']) ? strip_tags($data['phone']) : null,
            'title' => strip_tags($data['title']),
            'message' => strip_tags($data['message']),
            'location' => isset($data['location']) ? strip_tags($data['location']) : null,
            'attachment_path' => $path ?: null,
            'attachment_name' => $original,
            'allow_name' => (bool) ($data['allow_name'] ?? false),
        ]);

        if ((bool) setting('mail.notify_tips', true)) {
            Notifier::newsroom('Nova sugestão de pauta: '.$tip->title, 'Um leitor enviou uma sugestão de pauta', [
                'Assunto' => $tip->title, 'Onde' => (string) $tip->location, 'Leitor' => $tip->name, 'WhatsApp' => (string) $tip->phone,
                'Anexo' => $tip->attachment_name ? 'sim ('.$tip->attachment_name.')' : 'não', 'Relato' => $tip->message,
            ], route('admin.tips.show', $tip), $tip->email);
        }

        return back()->with('status', 'Sugestão enviada! A redação vai analisar e, se precisar, entra em contato.');
    }
}
