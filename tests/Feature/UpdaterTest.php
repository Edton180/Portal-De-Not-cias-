<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Tests\Feature;

use App\Enums\Role;
use App\Services\UpdateService;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class UpdaterTest extends TestCase
{
    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/pacote-teste-'.Str::random(6);
        mkdir($this->tmp, 0755, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->tmp));
        app(UpdateService::class)->cleanup();
        parent::tearDown();
    }

    private function file(string $rel, string $content): void
    {
        @mkdir(dirname($this->tmp.'/'.$rel), 0755, true);
        file_put_contents($this->tmp.'/'.$rel, $content);
    }

    /** Pacote mínimo: cópia de alguns arquivos reais + mudanças. */
    private function package(string $version = '9.9.9'): void
    {
        foreach (['artisan', 'composer.json', 'vendor/autoload.php', 'routes/web.php'] as $f) {
            $this->file($f, (string) file_get_contents(base_path($f)));
        }
        $this->file('config/portal.php', (string) preg_replace("/'version' => '[^']+'/", "'version' => '{$version}'", (string) file_get_contents(base_path('config/portal.php'))));
        $this->file('app/Support/RecursoNovoDoTeste.php', "<?php\n");
        $this->file('database/migrations/2099_01_01_000000_teste.php', "<?php\n");
        // nada disso pode ser tocado
        $this->file('.env', 'APP_KEY=roubada');
        $this->file('storage/app/installed.json', '{}');
        $this->file('public/uploads/foto.jpg', 'x');
        $this->file('database/database.sqlite', 'x');
        // alterado pela hospedagem no servidor: fica como está
        $this->file('public/.htaccess', "# outro conteúdo\n");
    }

    public function test_plan_lists_only_what_changes_and_never_touches_data(): void
    {
        $this->package();
        $plan = app(UpdateService::class)->planFromDirectory($this->tmp);

        $this->assertSame('9.9.9', $plan['version']);
        $this->assertSame(['config/portal.php'], $plan['changed'], 'arquivos iguais aos do servidor não entram');
        $this->assertContains('app/Support/RecursoNovoDoTeste.php', $plan['added']);
        $this->assertContains('2099_01_01_000000_teste', $plan['migrations']);
        $this->assertContains('public/.htaccess', $plan['kept']);
        $all = array_merge($plan['changed'], $plan['added'], $plan['removed']);
        foreach (['.env', 'storage/app/installed.json', 'public/uploads/foto.jpg', 'database/database.sqlite'] as $protected) {
            $this->assertNotContains($protected, $all);
        }
    }

    public function test_rejects_other_packages_old_php_and_unsafe_paths(): void
    {
        $service = app(UpdateService::class);

        $this->file('index.php', 'x');
        try {
            $service->planFromDirectory($this->tmp);
            $this->fail('aceitou um pacote que não é do portal');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('não é do Portal de Notícias', $e->getMessage());
        }

        $this->package();
        $this->file('composer.json', json_encode(['require' => ['php' => '^99.0']]));
        try {
            $service->planFromDirectory($this->tmp);
            $this->fail('aceitou um pacote que exige PHP mais novo');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('PHP 99.0', $e->getMessage());
        }

        $zip = new ZipArchive;
        $path = $this->tmp.'/malicioso.zip';
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('../../fora.php', '<?php');
        $zip->close();
        $this->expectExceptionMessage('caminhos inválidos');
        $service->prepare($path);
    }

    public function test_update_screen_shows_new_version_from_github(): void
    {
        Http::fake([
            'api.github.com/repos/*/releases/latest' => Http::response([
                'tag_name' => 'v9.9.9', 'body' => "Novidades da versão\n- item 1", 'published_at' => now()->toIso8601String(),
                'html_url' => 'https://github.com/x/y/releases/v9.9.9',
                'assets' => [['id' => 123, 'name' => 'portal-de-noticias.zip', 'size' => 1000, 'digest' => null]],
            ]),
        ]);
        $this->actingAs($this->user(Role::Admin))->get('/painel/atualizacoes')->assertForbidden();
        $this->actingAs($this->user())->get('/painel/atualizacoes?verificar=1')
            ->assertOk()->assertSee('Nova versão 9.9.9 disponível')->assertSee('Novidades da versão');

        // repositório privado sem token
        Http::swap(new Factory);
        Http::fake(['api.github.com/*' => Http::response(['message' => 'Not Found'], 404)]);
        $check = app(UpdateService::class)->check(true);
        $this->assertFalse($check['available']);
        $this->assertStringContainsString('token', (string) $check['error']);
    }

    public function test_update_settings_store_token_encrypted(): void
    {
        $this->actingAs($this->user())->post('/painel/atualizacoes/configuracoes', ['repo' => 'Edton180/Portal-De-Not-cias-', 'token' => 'github_pat_teste123', 'auto_check' => '1'])
            ->assertRedirect();
        $raw = (string) setting('update.token');
        $this->assertNotSame('github_pat_teste123', $raw);
        $this->assertSame('github_pat_teste123', decrypt($raw));
        $this->actingAs($this->user())->post('/painel/atualizacoes/configuracoes', ['repo' => 'nao é repo'])->assertSessionHasErrors('repo');
    }
}
