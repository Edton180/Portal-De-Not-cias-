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
use App\Models\Category;
use App\Models\ImportSource;
use App\Models\Post;
use App\Models\Tag;
use App\Services\ArticleExtractor;
use App\Services\BackupService;
use App\Services\SourceImporter;
use App\Support\ServerMonitor;
use App\Support\Settings;
use App\Support\SslCertificate;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class BackupMonitorImportTest extends TestCase
{
    /** @var list<string> */
    private array $before = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->before = glob(app(BackupService::class)->directory().'/*') ?: [];
    }

    protected function tearDown(): void
    {
        foreach (glob(app(BackupService::class)->directory().'/*') ?: [] as $f) {
            if (! in_array($f, $this->before, true)) {
                @unlink($f);
            }
        }
        @unlink(public_path('uploads/teste-backup/foto.jpg'));
        @rmdir(public_path('uploads/teste-backup'));
        parent::tearDown();
    }

    // ------------------------------------------------------------------ backup

    public function test_database_backup_restores_previous_state(): void
    {
        $service = app(BackupService::class);
        $kept = $this->makePost(['title' => 'Matéria que estava no backup']);
        $file = $service->create('banco');

        $kept->forceDelete();
        $this->makePost(['title' => 'Matéria criada depois do backup']);

        $result = $service->restore($service->path($file));

        $this->assertSame('banco', $result['tipo']);
        $this->assertTrue(Post::where('title', 'Matéria que estava no backup')->exists());
        $this->assertFalse(Post::where('title', 'Matéria criada depois do backup')->exists());
        // a cópia de segurança automática foi feita antes de restaurar
        $this->assertTrue(collect($service->list())->contains(fn ($b) => str_contains($b['note'], 'antes de restaurar')));
    }

    public function test_posts_backup_merges_without_deleting(): void
    {
        $service = app(BackupService::class);
        $post = $this->makePost(['title' => 'Ponte nova inaugurada']);
        $post->tags()->sync([Tag::create(['name' => 'Obras', 'slug' => 'obras'])->id]);
        $file = $service->create('materias');
        $this->assertGreaterThanOrEqual(1, (int) ($service->manifest($service->path($file))['counts']['matérias'] ?? 0));

        $post->tags()->detach();
        $post->forceDelete();
        $other = $this->makePost(['title' => 'Outra matéria que fica']);

        $r = $service->restore($service->path($file), ['safety' => false]);

        $back = Post::where('slug', $post->slug)->firstOrFail();
        $this->assertSame(['Obras'], $back->tags->pluck('name')->all());
        $this->assertTrue(Post::whereKey($other->id)->exists());
        $this->assertGreaterThanOrEqual(1, $r['matérias novas']);
    }

    public function test_restore_ignores_dangerous_paths(): void
    {
        $service = app(BackupService::class);
        $path = $service->directory().'/backup-imagens-teste.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('manifest.json', json_encode(['app' => 'portal-de-noticias', 'type' => 'imagens', 'created_at' => now()->toIso8601String(), 'site' => 'x']));
        $zip->addFromString('uploads/teste-backup/foto.jpg', 'jpg');
        $zip->addFromString('uploads/../../evil.php', '<?php echo 1;');
        $zip->addFromString('uploads/teste-backup/shell.php', '<?php echo 1;');
        $zip->close();

        $service->restore($path, ['safety' => false]);

        $this->assertFileExists(public_path('uploads/teste-backup/foto.jpg'));
        $this->assertFileDoesNotExist(public_path('uploads/teste-backup/shell.php'));
        $this->assertFileDoesNotExist(base_path('evil.php'));
    }

    public function test_backup_screen_permissions_and_password(): void
    {
        $owner = $this->user(Role::Admin);
        $this->actingAs($this->user(Role::Editor))->get('/painel/backups')->assertForbidden();
        $this->actingAs($owner)->get('/painel/backups')->assertOk()->assertSee('Backup automático');

        $this->actingAs($owner)->post('/painel/backups', ['type' => 'banco'])->assertSessionHas('success');
        $file = app(BackupService::class)->list()[0]['file'];
        // Baixar, enviar e restaurar: só o super admin (o backup leva a chave do sistema e as senhas).
        $this->actingAs($owner)->get('/painel/backups/'.$file.'/baixar')->assertForbidden();
        $this->actingAs($owner)->post('/painel/backups/'.$file.'/restaurar', ['password' => 'errada'])->assertForbidden();
        $super = $this->user(Role::SuperAdmin);
        $this->actingAs($super)->get('/painel/backups/'.$file.'/baixar')->assertOk()->assertHeader('content-type', 'application/zip');
        $this->actingAs($super)->post('/painel/backups/'.$file.'/restaurar', ['password' => 'errada'])->assertSessionHas('error');
        $this->actingAs($super)->get('/painel/backups/..%2F.env/baixar')->assertNotFound();

        $this->actingAs($owner)->post('/painel/backups/agendamento', ['auto' => 'daily', 'auto_type' => 'banco', 'hour' => 2, 'keep' => 5])->assertSessionHas('success');
        $this->assertSame('daily', setting('backup.auto'));
    }

    // ------------------------------------------------------------------ monitoramento

    public function test_monitor_is_super_admin_only_and_returns_live_numbers(): void
    {
        $this->actingAs($this->user(Role::Admin))->get('/painel/monitoramento')->assertForbidden();
        $admin = $this->user();
        ServerMonitor::beat();
        $this->actingAs($admin)->get('/painel/monitoramento')->assertOk()->assertSee('Espaço usado pelo portal')->assertSee('Tarefas agendadas (cron)');
        $this->actingAs($admin)->getJson('/painel/monitoramento/ao-vivo')->assertOk()->assertJsonStructure(['disk_pct', 'ram_pct', 'cpu_pct', 'load', 'time']);

        $this->artisan('portal:monitor')->assertSuccessful();
        $this->assertDatabaseCount('server_metrics', 1);
    }

    public function test_ssl_certificate_card_and_renewal_request(): void
    {
        $admin = $this->user();
        // endereço local: o painel explica que o certificado só existe com o domínio no ar
        Settings::set(['site.url' => 'http://localhost']);
        $this->actingAs($admin)->get('/painel/monitoramento')->assertOk()->assertSee('Certificado de segurança (https)')->assertSee('domínio próprio');
        // sem a renovação do instalar.sh (não é VPS): o botão explica o que fazer em vez de fingir que renovou
        $this->actingAs($admin)->post('/painel/monitoramento/renovar-certificado')->assertSessionHas('error');
        $this->assertFileDoesNotExist(SslCertificate::requestFile());
    }

    // ------------------------------------------------------------------ importação

    private function articleHtml(string $title, string $img = 'https://fonte.test/img/capa.jpg'): string
    {
        $ld = json_encode(['@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $title, 'datePublished' => '2026-11-20T10:00:00-03:00', 'image' => [$img], 'author' => ['@type' => 'Person', 'name' => 'Repórter da Fonte']]);

        return <<<HTML
<!doctype html><html><head><meta charset="utf-8"><title>{$title} | Agência Teste</title>
<meta property="og:site_name" content="Agência Teste"><meta property="og:description" content="Linha fina da matéria de teste.">
<script type="application/ld+json">{$ld}</script></head><body>
<header><nav><a href="/">Início</a><a href="/politica">Política</a></nav></header>
<main><article><h1>{$title}</h1>
<div class="share-buttons"><a href="#">Compartilhar no WhatsApp</a></div>
<div class="entry-content">
<p>Primeiro parágrafo da matéria com informação suficiente para ser reconhecido como texto principal da página.</p>
<p>Segundo parágrafo com mais detalhes sobre o assunto, citando a prefeitura e os moradores ouvidos pela reportagem.</p>
<div class="leia-tambem"><a href="/outra">Leia também: outra matéria</a></div>
<p>Terceiro parágrafo encerrando a notícia com a previsão das próximas etapas e o contato da assessoria.</p>
<img data-src="/img/interna.jpg" src="data:image/gif;base64,R0lGOD" alt="Foto interna">
</div></article><aside>Mais lidas da semana</aside></main><footer>Rodapé</footer></body></html>
HTML;
    }

    public function test_extractor_reads_article_and_drops_noise(): void
    {
        $a = app(ArticleExtractor::class)->fromHtml($this->articleHtml('Obra da orla começa em dezembro'), 'https://fonte.test/noticia/obra');

        $this->assertSame('Obra da orla começa em dezembro', $a['title']);
        $this->assertSame('Linha fina da matéria de teste.', $a['subtitle']);
        $this->assertSame('https://fonte.test/img/capa.jpg', $a['image']);
        $this->assertSame('Agência Teste', $a['site_name']);
        $this->assertStringContainsString('Primeiro parágrafo', $a['body']);
        $this->assertStringContainsString('Terceiro parágrafo', $a['body']);
        $this->assertStringNotContainsString('Compartilhar', $a['body']);
        $this->assertStringNotContainsString('Leia também', $a['body']);
        $this->assertStringNotContainsString('Mais lidas', $a['body']);
        $this->assertStringContainsString('https://fonte.test/img/interna.jpg', $a['body']);
    }

    public function test_rss_source_imports_full_text_once_with_credit(): void
    {
        $feed = '<?xml version="1.0"?><rss version="2.0"><channel><title>Agência</title>'
            .'<item><title>Primeira notícia da fonte</title><link>https://fonte.test/noticia/1?utm_source=rss</link><pubDate>Thu, 20 Nov 2026 10:00:00 -0300</pubDate><description>Resumo curto.</description><category>Cidades</category></item>'
            .'<item><title>Segunda notícia sobre futebol</title><link>https://fonte.test/noticia/2</link><description>Resumo.</description></item>'
            .'<item><title>Terceira notícia da fonte</title><link>https://fonte.test/noticia/3</link><description>Resumo curto.</description></item>'
            .'</channel></rss>';
        Http::fake([
            'fonte.test/feed' => Http::response($feed, 200, ['Content-Type' => 'application/rss+xml']),
            'fonte.test/noticia/1*' => Http::response($this->articleHtml('Primeira notícia da fonte')),
            'fonte.test/noticia/3' => Http::response($this->articleHtml('Terceira notícia da fonte')),
            'fonte.test/img/*' => Http::response('não é imagem', 200),
        ]);
        $source = ImportSource::create(['name' => 'Agência Teste', 'type' => 'rss', 'url' => 'https://fonte.test/feed', 'exclude_words' => 'futebol', 'download_images' => false]);

        $r = app(SourceImporter::class)->run($source);
        $this->assertSame(2, $r['created'], json_encode($r, JSON_UNESCAPED_UNICODE));

        $post = Post::where('title', 'Primeira notícia da fonte')->firstOrFail();
        $this->assertSame('draft', $post->status->value);
        $this->assertSame('https://fonte.test/noticia/1', $post->source_url);
        $this->assertSame('Agência Teste', $post->source_name);
        $this->assertSame($source->id, $post->import_source_id);
        $this->assertSame('Cidades', $post->category->name);
        $this->assertStringContainsString('Segundo parágrafo', $post->body);
        $this->assertFalse(Post::where('title', 'like', '%futebol%')->exists());

        // segunda busca: nada duplicado
        $this->assertSame(0, app(SourceImporter::class)->run($source->fresh())['created']);
        $this->assertSame(2, $source->fresh()->total_imported);
    }

    public function test_wordpress_and_sitemap_sources(): void
    {
        $wp = [[
            'title' => ['rendered' => 'Notícia via API do WordPress'], 'link' => 'https://wp.test/2026/11/noticia-api/', 'date' => '2026-11-21T09:00:00',
            'content' => ['rendered' => str_repeat('<p>Texto completo vindo da API do WordPress, com vários parágrafos de conteúdo.</p>', 12)],
            '_embedded' => ['wp:featuredmedia' => [['source_url' => 'https://wp.test/capa.jpg']], 'wp:term' => [[['name' => 'Economia']], [['name' => 'Comércio']]]],
        ]];
        $sitemap = '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">'
            .'<url><loc>https://mapa.test/noticia/abc</loc><news:news><news:publication_date>2026-11-22T08:00:00-03:00</news:publication_date><news:title>Notícia do sitemap</news:title></news:news></url>'
            .'<url><loc>https://mapa.test/tag/geral</loc></url></urlset>';
        Http::fake([
            'wp.test/wp-json/*' => Http::response($wp),
            'mapa.test/sitemap-news.xml' => Http::response($sitemap),
            'mapa.test/noticia/abc' => Http::response($this->articleHtml('Notícia do sitemap', 'https://mapa.test/capa.jpg')),
            '*' => Http::response('', 404),
        ]);
        $category = Category::first();
        $wpSource = ImportSource::create(['name' => 'Portal WP', 'type' => 'wordpress', 'url' => 'https://wp.test', 'download_images' => false, 'status' => 'published', 'category_id' => $category->id]);
        $mapSource = ImportSource::create(['name' => 'Portal Mapa', 'type' => 'sitemap', 'url' => 'https://mapa.test/sitemap-news.xml', 'download_images' => false]);

        $this->assertSame(1, app(SourceImporter::class)->run($wpSource)['created']);
        $this->assertSame(1, app(SourceImporter::class)->run($mapSource)['created']);

        $p = Post::where('title', 'Notícia via API do WordPress')->firstOrFail();
        $this->assertSame('published', $p->status->value);
        $this->assertSame($category->id, $p->category_id);
        $this->assertSame('https://wp.test/capa.jpg', $p->cover_path);
        $this->assertSame(['Comércio'], $p->tags->pluck('name')->all());
        $this->assertTrue(Post::where('title', 'Notícia do sitemap')->where('source_url', 'https://mapa.test/noticia/abc')->exists());
    }

    public function test_bulk_add_by_links_and_source_screens(): void
    {
        Http::fake([
            'site.test/materia-a' => Http::response($this->articleHtml('Matéria A em massa')),
            'site.test/materia-b' => Http::response($this->articleHtml('Matéria B em massa')),
            'site.test/quebrada' => Http::response('erro', 500),
            '*' => Http::response('', 404),
        ]);
        $editor = $this->user(Role::Editor);
        $this->actingAs($editor)->post('/painel/adicionar-em-massa', [
            'urls' => "https://site.test/materia-a\nhttps://site.test/materia-b\nhttps://site.test/materia-a\nhttps://site.test/quebrada",
            'status' => 'draft', 'credit_source' => '1',
        ])->assertRedirect('/painel/adicionar-em-massa')->assertSessionHas('bulk_results');

        $this->assertSame(1, Post::where('title', 'Matéria A em massa')->count());
        $this->assertTrue(Post::where('title', 'Matéria B em massa')->where('user_id', $editor->id)->exists());
        $this->actingAs($editor)->get('/painel/adicionar-em-massa')->assertOk()->assertSee('erro 500');

        // telas das fontes
        $this->actingAs($editor)->get('/painel/fontes')->assertOk();
        $this->actingAs($editor)->post('/painel/fontes', ['name' => 'Fonte X', 'type' => 'rss', 'url' => 'https://site.test/feed', 'status' => 'draft', 'frequency' => 60, 'max_per_run' => 5, 'is_active' => '1'])->assertRedirect();
        $source = ImportSource::where('name', 'Fonte X')->firstOrFail();
        $this->actingAs($editor)->get('/painel/fontes/'.$source->id.'/testar')->assertOk()->assertSee('Teste da fonte');
        $this->actingAs($this->user(Role::Reporter))->get('/painel/fontes')->assertForbidden();
    }
}
