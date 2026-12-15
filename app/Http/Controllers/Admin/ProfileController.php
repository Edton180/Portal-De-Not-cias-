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
use App\Services\MediaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Meu perfil: dados que aparecem na assinatura das matérias e na página do autor. */
class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.users.profile', ['user' => auth()->user()]);
    }

    public function update(Request $request, MediaService $media): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'job_title' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
            'social.instagram' => ['nullable', 'url', 'max:200'],
            'social.x' => ['nullable', 'url', 'max:200'],
            'social.linkedin' => ['nullable', 'url', 'max:200'],
            'current_password' => ['nullable', 'required_with:password', 'string'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if (! empty($data['password'])) {
            if (! Hash::check((string) $data['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'A senha atual não confere.']);
            }
            $user->password = $data['password'];
        }
        if ($request->hasFile('avatar')) {
            try {
                $user->avatar_path = $media->store($request->file('avatar'), $user, $data['name'], null, 'autores')->path;
            } catch (\RuntimeException $e) {
                return back()->withErrors(['avatar' => $e->getMessage()]);
            }
        }
        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'job_title' => $data['job_title'] ?? null,
            'bio' => $data['bio'] ?? null,
            'social' => array_filter($data['social'] ?? []),
        ])->save();

        return back()->with('success', 'Perfil atualizado.');
    }
}
