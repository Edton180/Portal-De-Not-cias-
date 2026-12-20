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
use App\Models\ActivityLog;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Verificação em duas etapas da própria conta (Meu perfil). */
class TwoFactorController extends Controller
{
    public function ativar(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasTwoFactor()) {
            return back();
        }
        $user->forceFill(['two_factor_secret' => Totp::novoSegredo(), 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();

        return back()->with('success', 'Agora cadastre a chave no aplicativo e digite o código de 6 dígitos para confirmar.');
    }

    public function confirmar(Request $request): RedirectResponse
    {
        $user = $request->user();
        $dados = $request->validate(['codigo' => ['required', 'string', 'max:20']]);
        if ($user->hasTwoFactor() || empty($user->two_factor_secret)) {
            return back();
        }
        if (! Totp::confere((string) $user->two_factor_secret, $dados['codigo'], $user->id)) {
            return back()->withErrors(['codigo' => 'Código incorreto. Confira o aplicativo (e a hora do celular) e tente de novo.']);
        }
        $codigos = Totp::codigosDeRecuperacao();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $codigos])->save();
        ActivityLog::record('settings', 'Ligou a verificação em duas etapas');

        return back()->with('success', 'Verificação em duas etapas ligada.')->with('codigos_2fa', $codigos);
    }

    public function codigos(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasTwoFactor() || ! $this->senhaConfere($request)) {
            return back()->withErrors(['senha_2fa' => 'A senha não confere.']);
        }
        $codigos = Totp::codigosDeRecuperacao();
        $user->forceFill(['two_factor_recovery_codes' => $codigos])->save();

        return back()->with('success', 'Novos códigos de recuperação gerados. Os antigos não valem mais.')->with('codigos_2fa', $codigos);
    }

    public function desativar(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $this->senhaConfere($request)) {
            return back()->withErrors(['senha_2fa' => 'A senha não confere.']);
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        ActivityLog::record('settings', 'Desligou a verificação em duas etapas');

        return back()->with('success', 'Verificação em duas etapas desligada.');
    }

    private function senhaConfere(Request $request): bool
    {
        return Hash::check((string) $request->input('senha_2fa', ''), (string) $request->user()->password);
    }
}
