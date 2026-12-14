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
use App\Support\Settings;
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
        foreach (['artisan', 'composer.json', 'vendor/autoload.php', 'routes/web.php', 'app/Providers/AppServiceProvider.php'] as $f) {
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

    public function test_public_repository_with_release_needs_no_token(): void
    {
        Http::fake([
            'api.github.com/repos/Edton180/Portal-De-Not-cias-' => Http::response(['private' => false, 'default_branch' => 'main']),
            'api.github.com/repos/*/releases/latest' => Http::response([
                'tag_name' => 'v9.9.9', 'body' => "Novidades da versão\n- item 1", 'published_at' => now()->toIso8601String(),
                'html_url' => 'https://github.com/x/y/releases/v9.9.9',
                'assets' => [['id' => 123, 'name' => 'portal-de-noticias.zip', 'size' => 1000, 'digest' => null]],
            ]),
            'raw.githubusercontent.com/*' => Http::response('', 404),
            'api.github.com/repos/*/contents/*' => Http::response(['message' => 'Not Found'], 404),
            'api.github.com/repos/*/commits/*' => Http::response(['message' => 'Not Found'], 404),
        ]);
        $this->actingAs($this->user(Role::Admin))->get('/painel/atualizacoes')->assertForbidden();
        $this->actingAs($this->user())->get('/painel/atualizacoes?verificar=1')
            ->assertOk()->assertSee('Nova versão 9.9.9 disponível')->assertSee('Novidades da versão')->assertSee('público');
        Http::assertSent(fn ($r) => ! $r->hasHeader('Authorization'));
    }

    public function test_without_release_uses_the_branch_code(): void
    {
        Http::fake([
            'api.github.com/repos/Edton180/Portal-De-Not-cias-' => Http::response(['private' => false, 'default_branch' => 'main']),
            'api.github.com/repos/*/releases/latest' => Http::response(['message' => 'Not Found'], 404),
            'raw.githubusercontent.com/Edton180/Portal-De-Not-cias-/main/config/portal.php' => Http::response("<?php return ['version' => '9.9.9'];"),
            'raw.githubusercontent.com/Edton180/Portal-De-Not-cias-/main/CHANGELOG.md' => Http::response("# Novidades\n\n## 9.9.9 — dezembro\n\n- Recurso novo da branch\n\n## 1.0.0\n\n- antigo"),
            'api.github.com/repos/*/commits/main' => Http::response(['commit' => ['committer' => ['date' => now()->toIso8601String()]]]),
        ]);
        $check = app(UpdateService::class)->check(true);
        $this->assertTrue($check['available']);
        $this->assertSame('branch', $check['source']);
        $this->assertSame('main', $check['branch']);
        $this->assertSame('- Recurso novo da branch', $check['notes']);
    }

    public function test_branch_version_is_read_from_the_api_when_the_raw_address_is_blocked(): void
    {
        Http::fake([
            'api.github.com/repos/Edton180/Portal-De-Not-cias-' => Http::response(['private' => false, 'default_branch' => 'main']),
            'api.github.com/repos/*/releases/latest' => Http::response(['message' => 'Not Found'], 404),
            'api.github.com/repos/*/contents/config/portal.php*' => Http::response(['content' => base64_encode("<?php return ['version' => '9.9.9'];")]),
            'api.github.com/repos/*/contents/CHANGELOG.md*' => Http::response(['content' => base64_encode("## 9.9.9\n\n- via api\n")]),
            'api.github.com/repos/*/commits/main' => Http::response(['commit' => ['committer' => ['date' => now()->toIso8601String()]]]),
            // o endereço raw bloqueado (como em hospedagens que barram esse domínio); sem isto o teste
            // baixava o arquivo de verdade do GitHub e falhava no CI
            'raw.githubusercontent.com/*' => Http::response('', 403),
        ]);
        $check = app(UpdateService::class)->check(true);
        $this->assertTrue($check['available']);
        $this->assertSame('9.9.9', $check['latest']);
        $this->assertSame('- via api', $check['notes']);
    }

    public function test_newer_branch_code_is_detected_even_when_an_older_release_exists(): void
    {
        Http::fake([
            'api.github.com/repos/Edton180/Portal-De-Not-cias-' => Http::response(['private' => false, 'default_branch' => 'main']),
            'api.github.com/repos/*/releases/latest' => Http::response([
                'tag_name' => 'v1.2.0', 'body' => 'antiga', 'assets' => [['id' => 7, 'name' => 'portal-de-noticias.zip', 'size' => 10]],
            ]),
            'raw.githubusercontent.com/Edton180/Portal-De-Not-cias-/main/config/portal.php' => Http::response("<?php return ['version' => '9.9.9'];"),
            'raw.githubusercontent.com/Edton180/Portal-De-Not-cias-/main/CHANGELOG.md' => Http::response("# Novidades\n\n## 9.9.9\n\n- Nova na branch\n"),
            'api.github.com/repos/*/commits/main' => Http::response(['commit' => ['committer' => ['date' => now()->toIso8601String()]]]),
        ]);
        $check = app(UpdateService::class)->check(true);
        $this->assertTrue($check['available']);
        $this->assertSame('9.9.9', $check['latest']);
        $this->assertSame('branch', $check['source']);
    }

    public function test_private_repository_requires_and_sends_the_token(): void
    {
        Http::fake(['api.github.com/*' => Http::response(['message' => 'Not Found'], 404)]);
        $check = app(UpdateService::class)->check(true);
        $this->assertFalse($check['available']);
        $this->assertStringContainsString('privado', (string) $check['error']);

        Settings::set(['update.token' => encrypt('github_pat_abc')]);
        Http::swap(new Factory);
        Http::fake([
            'api.github.com/repos/Edton180/Portal-De-Not-cias-' => Http::response(['private' => true, 'default_branch' => 'main']),
            'api.github.com/repos/*/releases/latest' => Http::response(['tag_name' => 'v9.9.9', 'body' => '', 'assets' => [['id' => 5, 'name' => 'portal-de-noticias.zip', 'size' => 10]]]),
        ]);
        $check = app(UpdateService::class)->check(true);
        $this->assertTrue($check['available']);
        $this->assertSame('privado', $check['visibility']);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer github_pat_abc'));
    }

    public function test_branch_code_without_vendor_keeps_server_libraries(): void
    {
        $this->package();
        exec('rm -rf '.escapeshellarg($this->tmp.'/vendor'));
        $this->file('tests/Feature/NaoVaiParaOServidor.php', '<?php');
        $this->file('composer.lock', (string) file_get_contents(base_path('composer.lock')));
        $plan = app(UpdateService::class)->planFromDirectory($this->tmp);
        $this->assertTrue($plan['source_only']);
        $this->assertNotContains('tests/Feature/NaoVaiParaOServidor.php', $plan['added']);
        foreach ($plan['removed'] as $p) {
            $this->assertStringStartsNotWith('vendor/', $p);
        }

        // bibliotecas trocadas: pede o pacote pronto
        $lock = json_decode((string) file_get_contents(base_path('composer.lock')), true);
        $lock['packages'][0]['version'] = '99.0.0';
        $this->file('composer.lock', (string) json_encode($lock));
        $this->expectExceptionMessage('trocou bibliotecas');
        app(UpdateService::class)->planFromDirectory($this->tmp);
    }

    public function test_update_settings_store_token_encrypted(): void
    {
        $this->actingAs($this->user())->post('/painel/atualizacoes/configuracoes', ['repo' => 'https://github.com/Edton180/Portal-De-Not-cias-.git', 'channel' => 'auto', 'token' => 'github_pat_teste123', 'auto_check' => '1'])
            ->assertRedirect();
        $this->assertSame('Edton180/Portal-De-Not-cias-', setting('update.repo'));
        $raw = (string) setting('update.token');
        $this->assertNotSame('github_pat_teste123', $raw);
        $this->assertSame('github_pat_teste123', decrypt($raw));
        $this->actingAs($this->user())->post('/painel/atualizacoes/configuracoes', ['repo' => 'nao é repo', 'channel' => 'auto'])->assertSessionHasErrors('repo');
    }

    public function test_update_is_still_found_when_the_api_quota_is_exhausted(): void
    {
        Http::fake([
            'api.github.com/*' => Http::response(['message' => 'API rate limit exceeded for 1.2.3.4.'], 403),
            'raw.githubusercontent.com/*/config/portal.php' => Http::response("<?php return ['version' => '9.9.9'];"),
            'raw.githubusercontent.com/*/CHANGELOG.md' => Http::response("# Novidades\n\n## 9.9.9\n\n- sem gastar a cota\n"),
        ]);
        $check = app(UpdateService::class)->check(true);
        $this->assertNull($check['error']);
        $this->assertTrue($check['available']);
        $this->assertSame('9.9.9', $check['latest']);
        $this->assertSame('branch', $check['source']);
        $this->assertStringContainsString('cota', (string) $check['visibility']);
    }

    public function test_only_the_release_channel_reports_the_quota_error(): void
    {
        Settings::set(['update.channel' => 'release']);
        Http::fake(['api.github.com/*' => Http::response(['message' => 'API rate limit exceeded'], 403)]);
        $check = app(UpdateService::class)->check(true);
        $this->assertStringContainsString('Limite de consultas', (string) $check['error']);
        $this->assertFalse($check['available']);
    }

    public function test_branch_code_is_downloaded_from_codeload_without_the_api(): void
    {
        $zip = $this->tmp.'/c.zip';
        $z = new ZipArchive;
        $z->open($zip, ZipArchive::CREATE);
        $z->addFromString('repo-abc/config/portal.php', random_bytes(3000));
        $z->close();
        Http::fake([
            'codeload.github.com/*' => Http::response(file_get_contents($zip)),
            'api.github.com/*' => Http::response(['message' => 'API rate limit exceeded'], 403),
        ]);
        $file = app(UpdateService::class)->downloadBranch('main', '9.9.9');
        $this->assertFileExists($file);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'api.github.com'));
    }

    public function test_download_confere_com_a_impressao_digital_atual_do_github_e_nao_com_a_do_cache(): void
    {
        $conteudo = str_repeat('pacote-novo', 200);
        $sha = hash('sha256', $conteudo);
        $n = 0;
        Http::fake(function () use ($conteudo, $sha, &$n) {
            // 1ª chamada: consulta a impressão digital atual; as seguintes baixam o pacote
            return ++$n === 1 ? Http::response(['id' => 123, 'digest' => 'sha256:'.$sha], 200) : Http::response($conteudo, 200);
        });
        // o cache guardou o digest de um pacote antigo (reenviado depois): o download ainda deve funcionar
        $file = app(UpdateService::class)->download(['id' => 123, 'size' => strlen($conteudo), 'digest' => 'sha256:'.str_repeat('a', 64)], '9.9.9');
        $this->assertFileExists($file);
    }

    public function test_download_incompleto_tenta_de_novo_e_depois_orienta_o_envio_manual(): void
    {
        $conteudo = str_repeat('pacote-novo', 200);
        $n = 0;
        Http::fake(function () use ($conteudo, &$n) {
            ++$n;

            return $n === 1 ? Http::response(['id' => 123, 'digest' => 'sha256:'.hash('sha256', $conteudo)], 200) : Http::response(substr($conteudo, 0, 1500), 200);
        });
        try {
            app(UpdateService::class)->download(['id' => 123, 'size' => strlen($conteudo), 'digest' => null], '9.9.8');
            $this->fail('devia recusar o pacote incompleto');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('1500 de '.strlen($conteudo).' bytes', $e->getMessage());
            $this->assertStringContainsString('Enviar pacote', $e->getMessage());
        }
        $this->assertSame(4, $n); // 1 consulta + 3 tentativas
    }

    public function test_download_que_vem_inteiro_na_segunda_tentativa_funciona(): void
    {
        $conteudo = str_repeat('pacote-novo', 200);
        $m = 0;
        Http::fake(function () use ($conteudo, &$m) {
            ++$m;

            return $m === 1 ? Http::response(['id' => 123, 'digest' => 'sha256:'.hash('sha256', $conteudo)], 200) : ($m === 2 ? Http::response(substr($conteudo, 0, 1500), 200) : Http::response($conteudo, 200));
        });
        $this->assertFileExists(app(UpdateService::class)->download(['id' => 123, 'size' => strlen($conteudo), 'digest' => null], '9.9.7'));
    }

    public function test_se_o_pacote_da_release_nao_baixa_usa_o_codigo_da_tag(): void
    {
        $pagina = '<html><body>'.str_repeat('Acesso negado. ', 100).'</body></html>';
        $codigo = str_repeat('codigo-da-tag', 300);
        Http::fake([
            'codeload.github.com/*' => Http::response($codigo, 200),
            '*' => Http::response($pagina, 200),
        ]);
        $file = app(UpdateService::class)->downloadLatest([
            'source' => 'release', 'latest' => '9.9.7',
            'asset' => ['id' => 55, 'size' => 13413163, 'digest' => null],
        ]);
        $this->assertFileExists($file);
        $this->assertStringContainsString('-codigo', $file);
        $this->assertSame($codigo, file_get_contents($file));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'codeload.github.com') && str_contains($r->url(), 'refs/tags/v9.9.7'));
    }

    public function test_erro_de_download_pequeno_mostra_o_comeco_da_resposta(): void
    {
        $n = 0;
        Http::fake(function () use (&$n) {
            return ++$n === 1 ? Http::response(['id' => 1], 200) : Http::response('<html>Blocked by firewall policy'.str_repeat(' ', 1500).'</html>', 200);
        });
        try {
            app(UpdateService::class)->download(['id' => 1, 'size' => 5000000, 'digest' => null], '9.9.6');
            $this->fail('devia falhar');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Blocked by firewall policy', $e->getMessage());
        }
    }
}
