@php($u = auth()->user())
<div class="card" id="aj-2fa" style="max-width:820px;margin-top:16px">
    <h3 style="margin:0 0 6px">Verificação em duas etapas</h3>
    <p class="help">Protege a sua conta mesmo que alguém descubra a senha: além dela, o login pede um código de 6 dígitos de um aplicativo no seu celular (Google Authenticator, Microsoft Authenticator, Authy...). Recomendado para todos, principalmente administradores.</p>
    @if (session('codigos_2fa'))
        <div class="alert ok"><strong>Guarde estes códigos de recuperação em lugar seguro.</strong> Cada um vale uma vez, se você perder o celular. Eles não aparecem de novo.
            <pre style="margin:8px 0 0;font-size:16px;line-height:1.7">{{ implode("\n", session('codigos_2fa')) }}</pre></div>
    @endif
    @if ($errors->has('codigo') || $errors->has('senha_2fa'))<div class="alert err">{{ $errors->first('codigo') ?: $errors->first('senha_2fa') }}</div>@endif
    @if ($u->hasTwoFactor())
        <p><strong>Ligada.</strong> Códigos de recuperação restantes: {{ count((array) $u->two_factor_recovery_codes) }}.</p>
        <form method="post" action="{{ route('admin.profile.2fa.codigos') }}" class="row" style="align-items:end">@csrf
            <div class="field"><label>Sua senha</label><input type="password" name="senha_2fa" autocomplete="current-password" required></div>
            <button class="btn ghost" type="submit">Gerar novos códigos de recuperação</button>
        </form>
        <form method="post" action="{{ route('admin.profile.2fa.desativar') }}" class="row" style="align-items:end;margin-top:8px">@csrf
            <div class="field"><label>Sua senha</label><input type="password" name="senha_2fa" autocomplete="current-password" required></div>
            <button class="btn ghost" type="submit">Desligar a verificação</button>
        </form>
    @elseif (! empty($u->two_factor_secret))
        <p><strong>Passo 1.</strong> No aplicativo autenticador, escolha "adicionar conta" e depois "inserir chave de configuração". Conta: <b>{{ $u->email }}</b>. Chave (por tempo):</p>
        <pre style="font-size:18px;letter-spacing:2px;user-select:all;word-break:break-all;white-space:pre-wrap">{{ $u->two_factor_secret }}</pre>
        <p class="help">Se o aplicativo aceitar link, use este: <a href="{{ \App\Support\Totp::uri((string) $u->two_factor_secret, $u->email, (string) setting('site.name', 'Portal')) }}">abrir no aplicativo</a>.</p>
        <p><strong>Passo 2.</strong> Digite o código de 6 dígitos que o aplicativo mostrar:</p>
        <form method="post" action="{{ route('admin.profile.2fa.confirmar') }}" class="row" style="align-items:end">@csrf
            <div class="field"><label>Código</label><input type="text" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required></div>
            <button class="btn" type="submit">Confirmar e ligar</button>
        </form>
    @else
        <form method="post" action="{{ route('admin.profile.2fa.ativar') }}">@csrf<button class="btn" type="submit">Ligar a verificação em duas etapas</button></form>
    @endif
</div>
