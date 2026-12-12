<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\SimpleMail;
use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $key = Str::lower($data['email']).'|'.$request->ip();
        $max = (int) config('portal.login_attempts', 5);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ValidationException::withMessages(['email' => 'Muitas tentativas. Tente de novo em '.RateLimiter::availableIn($key).' segundos.']);
        }

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos, ou conta desativada.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record('login', 'Entrou no painel');
        $this->loginAlert($request);

        return redirect()->intended(route('admin.dashboard'));
    }

    /** Aviso por e-mail a cada acesso ao painel (Configurações › Domínio e e-mail). */
    private function loginAlert(Request $request): void
    {
        if (! (bool) setting('mail.login_alert', true)) {
            return;
        }
        $user = $request->user();
        $ip = (string) $request->ip();
        $agent = mb_substr((string) $request->userAgent(), 0, 200);
        dispatch(function () use ($user, $ip, $agent) {
            try {
                Mail::to($user->email)->send(new SimpleMail(
                    subjectLine: 'Novo acesso ao painel · '.setting('site.name'),
                    heading: 'Novo acesso à sua conta',
                    lines: ['Olá, '.$user->name.'. Sua conta acabou de entrar no painel do '.setting('site.name').'.'],
                    buttonText: 'Não fui eu: trocar a senha',
                    buttonUrl: route('password.request'),
                    details: ['Quando' => now()->timezone(config('app.timezone'))->format('d/m/Y H:i'), 'IP' => $ip, 'Navegador' => $agent],
                    footnote: 'Se foi você, não precisa fazer nada.',
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        })->afterResponse();
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
