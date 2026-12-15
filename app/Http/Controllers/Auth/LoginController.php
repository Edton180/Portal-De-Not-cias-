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
use App\Models\User;
use App\Support\Totp;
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

        $credenciais = ['email' => $data['email'], 'password' => $data['password'], 'is_active' => true];
        if (! Auth::validate($credenciais)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos, ou conta desativada.']);
        }
        $user = Auth::getProvider()->retrieveByCredentials(['email' => $data['email'], 'is_active' => true]);

        // Com a verificação em duas etapas ligada, a senha certa ainda não entra: falta o código do aplicativo.
        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put('login.2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'em' => time()]);

            return redirect()->route('login.2fa');
        }

        RateLimiter::clear($key);

        return $this->concluir($request, $user, $request->boolean('remember'));
    }

    public function desafio(Request $request): View|RedirectResponse
    {
        return $this->pendente($request) ? view('auth.two-factor') : redirect()->route('login');
    }

    public function verificar(Request $request): RedirectResponse
    {
        $pend = $this->pendente($request);
        if (! $pend) {
            return redirect()->route('login')->withErrors(['email' => 'A verificação expirou. Entre de novo.']);
        }
        $codigo = trim((string) $request->validate(['codigo' => ['required', 'string', 'max:40']])['codigo']);
        $user = User::where('id', $pend['id'])->where('is_active', true)->first();
        $chave = '2fa|'.$pend['id'].'|'.$request->ip();
        if (! $user || ! $user->hasTwoFactor()) {
            $request->session()->forget('login.2fa');

            return redirect()->route('login');
        }
        if (RateLimiter::tooManyAttempts($chave, 5)) {
            throw ValidationException::withMessages(['codigo' => 'Muitas tentativas. Tente de novo em '.RateLimiter::availableIn($chave).' segundos.']);
        }

        $ok = Totp::confere((string) $user->two_factor_secret, $codigo, $user->id);
        if (! $ok) {
            $guardados = (array) $user->two_factor_recovery_codes;
            $limpo = strtolower(str_replace(' ', '', $codigo));
            foreach ($guardados as $i => $c) {
                if (hash_equals((string) $c, $limpo)) {
                    unset($guardados[$i]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($guardados)])->save();
                    $ok = true;
                    ActivityLog::record('login', 'Usou um código de recuperação da verificação em duas etapas');
                    break;
                }
            }
        }
        if (! $ok) {
            RateLimiter::hit($chave, 300);
            throw ValidationException::withMessages(['codigo' => 'Código incorreto. Confira o aplicativo e tente de novo.']);
        }

        RateLimiter::clear($chave);
        RateLimiter::clear(Str::lower($user->email).'|'.$request->ip());
        $request->session()->forget('login.2fa');

        return $this->concluir($request, $user, (bool) $pend['remember']);
    }

    /** @return array{id:int,remember:bool,em:int}|null */
    private function pendente(Request $request): ?array
    {
        $p = $request->session()->get('login.2fa');

        return is_array($p) && isset($p['id'], $p['em']) && time() - (int) $p['em'] < 600 ? $p : null;
    }

    private function concluir(Request $request, User $user, bool $lembrar): RedirectResponse
    {
        Auth::login($user, $lembrar);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_seen_at' => now()])->save();
        ActivityLog::record('login', 'Entrou no painel ('.\App\Support\Dispositivo::resumo((string) $request->userAgent()).')');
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
