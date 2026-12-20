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
use App\Models\ContactMessage;
use App\Support\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Fale conosco, com assuntos e campos extras definidos em Configurações › Formulário de contato. */
class ContactController extends Controller
{
    public function show(): View
    {
        return view('site.contact', ['fields' => $this->fields(), 'subjects' => $this->subjects()]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('website')) {
            return back()->with('status', 'Mensagem enviada. Obrigado!');
        }
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => $this->subjects() ? ['required', 'in:'.implode(',', array_map(fn ($s) => str_replace(',', '', $s), $this->subjects()))] : ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'accept' => ['accepted'],
        ];
        $names = ['name' => 'nome', 'message' => 'mensagem', 'subject' => 'assunto', 'accept' => 'aceite da política de privacidade'];
        foreach ($this->fields() as $f) {
            $r = [$f['required'] ? 'required' : 'nullable'];
            $r[] = match ($f['type']) {
                'email' => 'email',
                'number' => 'numeric',
                'date' => 'date',
                'checkbox' => 'boolean',
                default => 'string',
            };
            if ($f['type'] === 'select' && $f['options'] !== '') {
                $r[] = 'in:'.implode(',', array_map(fn ($o) => str_replace(',', '', $o), $this->options($f)));
            }
            if (! in_array($f['type'], ['checkbox', 'number', 'date'], true)) {
                $r[] = 'max:2000';
            }
            $rules['extra.'.$f['key']] = $r;
            $names['extra.'.$f['key']] = mb_strtolower($f['label']);
        }
        $data = $request->validate($rules, [], $names);

        $extra = [];
        foreach ($this->fields() as $f) {
            $v = $data['extra'][$f['key']] ?? null;
            if ($v !== null && $v !== '') {
                $extra[$f['label']] = $f['type'] === 'checkbox' ? 'Sim' : strip_tags((string) $v);
            }
        }
        $msg = ContactMessage::create([
            'name' => strip_tags($data['name']),
            'email' => $data['email'],
            'phone' => isset($data['phone']) ? strip_tags($data['phone']) : null,
            'subject' => isset($data['subject']) ? strip_tags($data['subject']) : null,
            'message' => strip_tags($data['message']),
            'extra' => $extra ?: null,
        ]);

        if ((bool) setting('mail.notify_contact', true)) {
            $to = setting('contact.recipient') ? [setting('contact.recipient')] : null;
            Notifier::newsroom('Nova mensagem: '.($msg->subject ?: 'Fale conosco'), 'Nova mensagem pelo Fale conosco', array_merge(
                ['Nome' => $msg->name, 'E-mail' => $msg->email, 'Telefone' => (string) $msg->phone, 'Assunto' => (string) $msg->subject],
                $extra,
                ['Mensagem' => $msg->message],
            ), route('admin.messages.show', $msg), $msg->email, $to);
        }

        return back()->with('status', (string) setting('contact.success', 'Mensagem enviada.'));
    }

    /** @return list<array{key: string, label: string, type: string, required: bool, options: string}> */
    private function fields(): array
    {
        return array_values(array_filter((array) setting('contact.fields', []), fn ($f) => is_array($f) && ! empty($f['label']) && ! empty($f['key'])));
    }

    /** @return list<string> */
    private function subjects(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) setting('contact.subjects', '')) ?: [])));
    }

    /** @return list<string> */
    private function options(array $f): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n;]+/', (string) $f['options']) ?: [])));
    }
}
