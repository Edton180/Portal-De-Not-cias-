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
use App\Http\Controllers\Admin\ImportUploadController;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EnvioPorPartesTest extends TestCase
{
    protected function tearDown(): void
    {
        File::deleteDirectory(ImportUploadController::dir());
        parent::tearDown();
    }

    private function parte(string $bytes): UploadedFile
    {
        $f = tempnam(sys_get_temp_dir(), 'parte');
        file_put_contents($f, $bytes);

        return new UploadedFile($f, 'parte', 'application/octet-stream', null, true);
    }

    public function test_a_large_file_is_uploaded_in_parts_and_resumes(): void
    {
        $user = $this->user(Role::SuperAdmin);
        $conteudo = str_repeat("INSERT INTO x VALUES (1);\n", 400);
        $size = strlen($conteudo);

        $start = $this->actingAs($user)->postJson('/painel/importar/envio/iniciar', ['name' => 'banco antigo.sql', 'size' => $size])->assertOk();
        $id = $start->json('id');
        $this->assertSame(0, $start->json('offset'));
        $this->assertGreaterThan(0, $start->json('chunk'));

        $this->actingAs($user)->post("/painel/importar/envio/$id", ['offset' => 0, 'chunk' => $this->parte(substr($conteudo, 0, 4000))])->assertOk()->assertJson(['offset' => 4000]);
        // parte repetida ou fora de ordem: o servidor diz onde parou
        $this->actingAs($user)->post("/painel/importar/envio/$id", ['offset' => 0, 'chunk' => $this->parte(substr($conteudo, 0, 4000))])->assertStatus(409)->assertJson(['offset' => 4000]);
        // enviar de novo o mesmo arquivo retoma
        $this->actingAs($user)->postJson('/painel/importar/envio/iniciar', ['name' => 'banco antigo.sql', 'size' => $size])->assertJson(['id' => $id, 'offset' => 4000]);
        $this->actingAs($user)->postJson("/painel/importar/envio/$id/concluir")->assertStatus(409);

        $this->actingAs($user)->post("/painel/importar/envio/$id", ['offset' => 4000, 'chunk' => $this->parte(substr($conteudo, 4000))])->assertOk();
        $fim = $this->actingAs($user)->postJson("/painel/importar/envio/$id/concluir")->assertOk();
        $this->assertSame($conteudo, file_get_contents($fim->json('path')));
        $this->assertStringStartsWith(ImportUploadController::dir($id), $fim->json('path'));
    }

    public function test_only_safe_extensions_and_names_are_accepted(): void
    {
        $user = $this->user(Role::SuperAdmin);
        $this->actingAs($user)->postJson('/painel/importar/envio/iniciar', ['name' => 'shell.php', 'size' => 10])->assertStatus(422);
        $r = $this->actingAs($user)->postJson('/painel/importar/envio/iniciar', ['name' => '../../public/.htaccess.sql', 'size' => 10])->assertOk();
        $this->assertStringNotContainsString('..', file_get_contents(ImportUploadController::dir($r->json('id')).'/meta.json'));
        $this->actingAs($user)->post('/painel/importar/envio/zzzz', ['offset' => 0, 'chunk' => $this->parte('x')])->assertNotFound();
    }

    public function test_only_the_super_admin_can_upload_and_it_requires_login(): void
    {
        $this->postJson('/painel/importar/envio/iniciar', ['name' => 'a.sql', 'size' => 10])->assertStatus(401);
        $editor = $this->user(Role::Editor);
        $this->actingAs($editor)->postJson('/painel/importar/envio/iniciar', ['name' => 'a.sql', 'size' => 10])->assertForbidden();
    }

    public function test_a_corrupt_zip_is_discarded_on_finish(): void
    {
        $user = $this->user(Role::SuperAdmin);
        $id = $this->actingAs($user)->postJson('/painel/importar/envio/iniciar', ['name' => 'site.zip', 'size' => 5])->json('id');
        $this->actingAs($user)->post("/painel/importar/envio/$id", ['offset' => 0, 'chunk' => $this->parte('12345')])->assertOk();
        $this->actingAs($user)->postJson("/painel/importar/envio/$id/concluir")->assertStatus(422);
        $this->assertDirectoryDoesNotExist(ImportUploadController::dir($id));
    }

    public function test_the_import_screen_shows_the_upload_box_to_the_super_admin(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin))->get('/painel/importar')->assertOk()->assertSee('Importar o site antigo de uma vez', false)->assertSee('Executar importação', false)->assertSee('data-envio', false);
    }

    public function test_chunk_route_has_no_rate_limit_and_file_pickers_do_not_hide_sql_on_android(): void
    {
        $mw = Route::getRoutes()->getByName('admin.import.upload.chunk')->gatherMiddleware();
        $this->assertEmpty(array_filter($mw, fn ($m) => is_string($m) && str_starts_with($m, 'throttle')), 'um arquivo de vários GB tem milhares de partes');
        $html = $this->actingAs($this->user(Role::SuperAdmin))->get('/painel/importar')->getContent();
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*data-envio-file[^>]*accept=/', $html, 'accept=".sql" faz o seletor do Android esconder o arquivo');
    }
}
