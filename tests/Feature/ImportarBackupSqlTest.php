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
use App\Models\Post;
use App\Services\Legado\SqlImportJob;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class ImportarBackupSqlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        Http::fake(['*' => Http::response('', 404)]);
    }

    protected function tearDown(): void
    {
        foreach (glob(SqlImportJob::dir().'/*') ?: [] as $d) {
            SqlImportJob::remove(basename($d));
        }
        parent::tearDown();
    }

    /** Envia o backup pelo painel e roda as etapas até terminar, como o navegador faz. */
    private function importar(UploadedFile $file): string
    {
        $admin = $this->user(Role::SuperAdmin);
        $res = $this->actingAs($admin)->post(route('admin.import.sql.upload'), ['sql_file' => $file, 'status' => 'published', 'download_images' => 1]);
        $res->assertRedirect();
        $id = basename((string) parse_url($res->headers->get('Location'), PHP_URL_PATH));
        $this->actingAs($admin)->get(route('admin.import.sql.show', $id))->assertOk()->assertSee('Começar importação');
        for ($i = 0; $i < 20; $i++) {
            $r = $this->actingAs($admin)->postJson(route('admin.import.sql.step', $id))->assertOk()->json();
            if ($r['finished']) {
                return $id;
            }
        }
        $this->fail('A importação não terminou.');
    }

    public function test_sistema_antigo_backup_uploaded_zipped_imports_everything(): void
    {
        $zip = tempnam(sys_get_temp_dir(), 'z').'.zip';
        $z = new ZipArchive;
        $z->open($zip, ZipArchive::CREATE);
        $z->addFile(base_path('tests/fixtures/legado-sistema-antigo.sql'), 'backup/u123_portal.sql');
        $z->close();

        $id = $this->importar(new UploadedFile($zip, 'backup.zip', 'application/zip', null, true));

        $this->assertNotNull(Post::where('legacy_ref', 'antigo:10')->first());
        $this->assertNull(Post::where('legacy_ref', 'antigo:12')->first(), 'matéria de teste fica de fora');
        $data = SqlImportJob::find($id)->data();
        $this->assertSame(5, $data['total']);
        $this->assertSame(4, $data['report']['created']);
    }

    public function test_wordpress_backup_with_any_table_prefix(): void
    {
        $this->importar(UploadedFile::fake()->createWithContent('site.sql', (string) file_get_contents(base_path('tests/fixtures/wordpress.sql'))));

        $post = Post::where('slug', 'feira-de-ciencias')->firstOrFail();
        $this->assertSame('Educação', $post->category->name);
        $this->assertSame(['escolas'], $post->tags->pluck('name')->all());
        $this->assertSame('Joana Repórter', $post->author->name);
        $this->assertStringContainsString("<p>Segundo parágrafo com 'aspas'.</p>", $post->body);
        $this->assertSame('2023-03-01 08:00', $post->published_at->format('Y-m-d H:i'));
        $this->assertSame('draft', Post::where('slug', 'rascunho')->first()->status->value);
        $this->assertNull(Post::where('slug', 'quem-somos')->first(), 'páginas e anexos não viram matéria');
    }

    public function test_unknown_backup_is_refused_with_a_clear_message(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin))
            ->post(route('admin.import.sql.upload'), ['sql_file' => UploadedFile::fake()->createWithContent('loja.sql', "CREATE TABLE `produtos` (`id` int);\n"), 'status' => 'published'])
            ->assertSessionHasErrors('sql_file');
    }

    public function test_server_path_option_is_only_for_super_admin(): void
    {
        $this->actingAs($this->user(Role::Editor))
            ->post(route('admin.import.sql.upload'), ['sql_path' => base_path('tests/fixtures/wordpress.sql'), 'status' => 'published'])
            ->assertSessionHasErrors('sql_path');
    }

    public function test_one_click_import_from_a_site_zip_that_has_the_sql_inside(): void
    {
        $zip = tempnam(sys_get_temp_dir(), 'z').'.zip';
        $z = new ZipArchive;
        $z->open($zip, ZipArchive::CREATE);
        $z->addFromString('public_html/pequeno.sql', '-- vazio');
        $z->addFile(base_path('tests/fixtures/legado-sistema-antigo.sql'), 'public_html/banco_antigo.sql');
        $z->close();

        $admin = $this->user(Role::SuperAdmin);
        $res = $this->actingAs($admin)->post(route('admin.import.sql.upload'), ['sql_path' => $zip, 'old_folder' => $zip, 'auto' => '1', 'status' => 'published', 'download_images' => 1]);
        $res->assertRedirect();
        $this->assertStringContainsString('auto=1', (string) $res->headers->get('Location'));
        $id = basename((string) parse_url((string) $res->headers->get('Location'), PHP_URL_PATH));
        $this->assertSame(5, SqlImportJob::find($id)->data()['total'], 'escolhe o maior .sql do zip');
        $this->actingAs($admin)->get((string) $res->headers->get('Location'))->assertOk()->assertSee('matéria(s) no backup');
    }
}
