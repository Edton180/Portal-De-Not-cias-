<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="robots" content="noindex">
    <title>Instalação · Portal de Notícias</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/painel.css') }}?v={{ config('portal.version') }}">
</head>
<body class="auth-page">
<div class="auth-box install">
    <div class="auth-logo"><span class="adm-logo">N</span>Portal de Notícias · Instalação</div>
    <p style="margin-top:8px">Preencha uma única vez. O instalador confere o servidor, cria o banco, o super admin e deixa o site pronto, com tema e página inicial organizados.</p>
    <div class="steps"><div><b>1</b>Servidor</div><div><b>2</b>Portal</div><div><b>3</b>Banco de dados</div><div><b>4</b>Super admin</div></div>

    @if ($errors->any())<div class="alert err"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <fieldset>
        <legend>1. Servidor</legend>
        <ul class="checks">
            @foreach ($checks as $c)
                <li class="{{ $c['ok'] ? 'y' : ($c['required'] ? 'n' : 'o') }}">{{ $c['ok'] ? '✔' : ($c['required'] ? '✘' : '!') }} {{ $c['label'] }}</li>
            @endforeach
        </ul>
        @if (collect($checks)->contains(fn ($c) => ! $c['ok'] && $c['required']))
            <p class="alert warn" style="margin:12px 0 0">Corrija os itens com ✘ (peça ao suporte da hospedagem ou veja docs/instalacao) e recarregue esta página.</p>
        @endif
    </fieldset>

    <form method="post" action="{{ route('install.store') }}">
        @csrf
        <fieldset>
            <legend>2. Portal</legend>
            <div class="row">
                <div class="field"><label>Nome do portal</label><input type="text" name="site_name" value="{{ old('site_name', 'Portal de Notícias') }}" required></div>
                <div class="field"><label>Endereço do site</label><input type="url" name="site_url" value="{{ old('site_url', $url) }}" required><small>Com https:// se o domínio já tiver certificado.</small></div>
            </div>
            <div class="row">
                <div class="field"><label>Tema inicial</label>
                    <select name="theme">@foreach (config('themes.themes') as $k => $t)<option value="{{ $k }}" @selected(old('theme', 'aurora') === $k)>{{ $t['name'] }} — {{ \Illuminate\Support\Str::limit($t['description'], 60) }}</option>@endforeach</select>
                    <small>Pode trocar quando quiser em Painel › Temas.</small>
                </div>
                <div class="field"><label>Organização da página inicial</label>
                    <select name="home_preset">@foreach (\App\Support\HomePresets::list() as $k => $p)<option value="{{ $k }}" @selected(old('home_preset', 'completo') === $k)>{{ $p['label'] }}</option>@endforeach</select>
                    <small>Modelo pronto; cada seção pode ser mudada depois.</small>
                </div>
            </div>
            <label class="check"><input type="checkbox" name="demo" value="1" @checked(old('demo'))> Instalar com notícias e anúncios de demonstração <small>Bom para conhecer o sistema. Os dados fictícios podem ser apagados depois.</small></label>
        </fieldset>

        <fieldset>
            <legend>3. Banco de dados</legend>
            <div class="field">
                <label class="check"><input type="radio" name="db_connection" value="mysql" @checked(old('db_connection', $hasMysql ? 'mysql' : 'sqlite') === 'mysql') @disabled(! $hasMysql)> MySQL / MariaDB (recomendado para hospedagem e VPS)</label>
                <label class="check"><input type="radio" name="db_connection" value="sqlite" @checked(old('db_connection', $hasMysql ? 'mysql' : 'sqlite') === 'sqlite') @disabled(! $hasSqlite)> SQLite (arquivo único, bom para testar no computador)</label>
            </div>
            <div data-show-when="db_connection:mysql">
                <div class="row">
                    <div class="field"><label>Servidor</label><input type="text" name="db_host" value="{{ old('db_host', '127.0.0.1') }}"><small>No cPanel quase sempre é "localhost".</small></div>
                    <div class="field"><label>Porta</label><input type="number" name="db_port" value="{{ old('db_port', 3306) }}"></div>
                </div>
                <div class="row-3">
                    <div class="field"><label>Nome do banco</label><input type="text" name="db_database" value="{{ old('db_database') }}"></div>
                    <div class="field"><label>Usuário</label><input type="text" name="db_username" value="{{ old('db_username') }}" autocomplete="off"></div>
                    <div class="field"><label>Senha</label><input type="password" name="db_password" autocomplete="new-password"></div>
                </div>
                <small class="hint">O banco precisa estar vazio, com codificação utf8mb4.</small>
            </div>
        </fieldset>

        <fieldset>
            <legend>4. Super admin (dono do sistema)</legend>
            <div class="row">
                <div class="field"><label>Seu nome</label><input type="text" name="admin_name" value="{{ old('admin_name') }}" required></div>
                <div class="field"><label>E-mail de acesso</label><input type="email" name="admin_email" value="{{ old('admin_email') }}" required></div>
            </div>
            <div class="row">
                <div class="field"><label>Senha</label><input type="password" name="admin_password" required minlength="8" autocomplete="new-password"></div>
                <div class="field"><label>Repita a senha</label><input type="password" name="admin_password_confirmation" required minlength="8" autocomplete="new-password"></div>
            </div>
            <small class="hint">O super admin tem acesso a tudo e não pode ser excluído. Depois você cria os usuários do dono do portal, editores e repórteres.</small>
        </fieldset>

        <button class="btn" type="submit">Instalar o portal</button>
    </form>
    <p class="auth-foot">Portal de Notícias v{{ config('portal.version') }} · Desenvolvido por <a href="{{ config('portal.author.url') }}" target="_blank" rel="noopener">{{ config('portal.author.name') }}</a></p>
</div>
<script src="{{ asset('js/painel.js') }}" defer></script>
</body>
</html>
