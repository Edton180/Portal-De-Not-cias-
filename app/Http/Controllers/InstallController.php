<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use App\Support\HomePresets;
use App\Support\Installation;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Instalador pelo navegador: confere o servidor, grava o .env, cria as tabelas, o super admin e o
 * conteúdo inicial. Funciona em VPS, hospedagem cPanel e no computador (localhost).
 */
class InstallController extends Controller
{
    public const EXTENSIONS = ['pdo', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'gd', 'curl', 'dom', 'zip'];

    public function show(Request $request): View
    {
        return view('install.index', [
            'checks' => $this->checks(),
            'url' => rtrim($request->root(), '/'),
            'hasSqlite' => extension_loaded('pdo_sqlite'),
            'hasMysql' => extension_loaded('pdo_mysql'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        sem_limite_de_tempo(300);
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_url' => ['required', 'url', 'max:200'],
            'db_connection' => ['required', 'in:mysql,sqlite'],
            'db_host' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:200'],
            'db_port' => ['nullable', 'integer'],
            'db_database' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:120'],
            'db_username' => ['required_if:db_connection,mysql', 'nullable', 'string', 'max:120'],
            'db_password' => ['nullable', 'string', 'max:200'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:150'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'theme' => ['required', 'in:'.implode(',', array_keys(config('themes.themes')))],
            'home_preset' => ['required', 'in:completo,regional,revista,enxuto'],
            'demo' => ['nullable', 'boolean'],
        ], [], [
            'site_name' => 'nome do portal', 'site_url' => 'endereço do site', 'db_database' => 'nome do banco',
            'db_username' => 'usuário do banco', 'admin_password' => 'senha do super admin',
        ]);

        foreach ($this->checks() as $c) {
            if (! $c['ok'] && $c['required']) {
                return back()->withInput()->withErrors(['install' => 'O servidor ainda não atende a todos os requisitos: '.$c['label']]);
            }
        }

        $db = $data['db_connection'] === 'sqlite'
            ? ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => database_path('database.sqlite'), 'DB_HOST' => '', 'DB_PORT' => '', 'DB_USERNAME' => '', 'DB_PASSWORD' => '']
            : ['DB_CONNECTION' => 'mysql', 'DB_HOST' => $data['db_host'], 'DB_PORT' => (string) ($data['db_port'] ?: 3306), 'DB_DATABASE' => $data['db_database'], 'DB_USERNAME' => $data['db_username'], 'DB_PASSWORD' => (string) ($data['db_password'] ?? '')];

        if ($db['DB_CONNECTION'] === 'sqlite' && ! is_file($db['DB_DATABASE'])) {
            @touch($db['DB_DATABASE']);
        }

        // testa a conexão antes de gravar qualquer coisa
        Config::set('database.connections.install', $db['DB_CONNECTION'] === 'sqlite'
            ? ['driver' => 'sqlite', 'database' => $db['DB_DATABASE'], 'prefix' => '', 'foreign_key_constraints' => true]
            : ['driver' => 'mysql', 'host' => $db['DB_HOST'], 'port' => $db['DB_PORT'], 'database' => $db['DB_DATABASE'], 'username' => $db['DB_USERNAME'], 'password' => $db['DB_PASSWORD'], 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '']);
        try {
            DB::connection('install')->getPdo();
            if (DB::connection('install')->getSchemaBuilder()->hasTable('posts')) {
                return back()->withInput()->withErrors(['install' => 'Esse banco já tem um portal instalado. Use um banco vazio.']);
            }
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['install' => 'Não foi possível conectar ao banco: '.Str::limit($e->getMessage(), 220)]);
        }

        $https = str_starts_with($data['site_url'], 'https://');
        $this->writeEnv(array_merge($db, [
            'APP_NAME' => $data['site_name'],
            'APP_URL' => rtrim($data['site_url'], '/'),
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'SESSION_SECURE_COOKIE' => $https ? 'true' : 'false',
        ]));

        Config::set('database.default', $db['DB_CONNECTION']);
        Config::set('database.connections.'.$db['DB_CONNECTION'], array_merge(config('database.connections.'.$db['DB_CONNECTION']), config('database.connections.install')));
        DB::purge($db['DB_CONNECTION']);

        try {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);

            $admin = User::create([
                'name' => $data['admin_name'],
                'slug' => Str::slug($data['admin_name']) ?: 'admin',
                'email' => $data['admin_email'],
                'password' => $data['admin_password'],
                'role' => Role::SuperAdmin,
                'job_title' => 'Super admin',
            ]);

            Settings::set(['site.name' => $data['site_name'], 'theme.active' => $data['theme']]);

            if ($request->boolean('demo')) {
                Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
                Settings::set(['site.name' => $data['site_name']]);
            }
            HomePresets::apply($data['home_preset']);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['install' => 'A instalação parou ao criar as tabelas: '.Str::limit($e->getMessage(), 300)]);
        }

        @mkdir(public_path('uploads'), 0755, true);
        Installation::markComplete();

        // o .env acabou de mudar (banco e endereço): o login acontece numa requisição nova, já com a configuração final
        return redirect()->route('login')->withInput(['email' => $admin->email])
            ->with('status', 'Portal instalado! Entre com o e-mail e a senha do super admin. Depois, comece por Configurações e Página inicial.');
    }

    /** @return list<array{label: string, ok: bool, required: bool}> */
    private function checks(): array
    {
        $out = [['label' => 'PHP 8.3 ou superior (atual: '.PHP_VERSION.')', 'ok' => version_compare(PHP_VERSION, '8.3.0', '>='), 'required' => true]];
        foreach (self::EXTENSIONS as $ext) {
            $out[] = ['label' => 'Extensão '.$ext.($ext === 'zip' ? ' (backups)' : ''), 'ok' => extension_loaded($ext), 'required' => $ext !== 'zip'];
        }
        $out[] = ['label' => 'Extensão pdo_mysql ou pdo_sqlite (banco de dados)', 'ok' => extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'), 'required' => true];
        $out[] = ['label' => 'Suporte a WebP no GD (imagens leves)', 'ok' => function_exists('imagewebp'), 'required' => false];
        foreach (['storage', 'bootstrap/cache', 'public/uploads'] as $dir) {
            $path = base_path($dir);
            @mkdir($path, 0755, true);
            $out[] = ['label' => 'Pasta '.$dir.' com permissão de escrita', 'ok' => is_writable($path), 'required' => true];
        }
        $out[] = ['label' => 'Arquivo .env com permissão de escrita', 'ok' => is_writable(base_path('.env')) || (! file_exists(base_path('.env')) && is_writable(base_path())), 'required' => true];

        return $out;
    }

    /** @param array<string, string> $values */
    private function writeEnv(array $values): void
    {
        $path = base_path('.env');
        $content = is_file($path) ? (string) file_get_contents($path) : (string) file_get_contents(base_path('.env.example'));
        if (! preg_match('/^APP_KEY=base64:/m', $content)) {
            $values['APP_KEY'] = 'base64:'.base64_encode(random_bytes(32));
        }
        foreach ($values as $key => $value) {
            $value = (string) $value;
            $line = $key.'='.(preg_match('/[\s#"\'$\\\\]/', $value) || $value === '' ? '"'.str_replace(['\\', '"'], ['\\\\', '\"'], $value).'"' : $value);
            if (preg_match('/^#?\s*'.preg_quote($key, '/').'=.*$/m', $content)) {
                $content = (string) preg_replace('/^#?\s*'.preg_quote($key, '/').'=.*$/m', str_replace('$', '\$', $line), $content, 1);
            } else {
                $content .= "\n".$line;
            }
        }
        file_put_contents($path, $content);
    }
}
