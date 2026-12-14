<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\Role;
use App\Models\Ad;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportarSistemaAntigoTest extends TestCase
{
    private string $pasta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user(Role::SuperAdmin);
        $this->pasta = sys_get_temp_dir().'/hs-antigo-'.uniqid();
        File::makeDirectory($this->pasta.'/editor/midia/banner/noticias', 0755, true);
        File::makeDirectory($this->pasta.'/img', 0755, true);
        foreach (['editor/midia/10_midia_pcipal_img_1.webp', 'editor/midia/10_midia_2_img_1.webp', 'editor/midia/banner/hs_top_1.webp', 'editor/midia/banner/A_1.webp', 'editor/midia/banner/noticias/10_banner_img_1.webp', 'img/hs-site.png', 'img/hs-logo.png'] as $f) {
            $im = imagecreatetruecolor(300, 200);
            str_ends_with($f, '.png') ? imagepng($im, $this->pasta.'/'.$f) : imagewebp($im, $this->pasta.'/'.$f);
        }
        Http::fake(['img.youtube.com/*' => Http::response(str_repeat('x', 10), 404)]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->pasta);
        parent::tearDown();
    }

    private function importar(array $extra = []): void
    {
        \App\Support\Settings::set(['site.name' => 'Meu Portal']);
        $this->artisan('portal:importar-sistema-antigo', ['sql' => base_path('tests/fixtures/legado-sistema-antigo.sql'), '--pasta' => $this->pasta] + $extra)->assertSuccessful();
    }

    public function test_news_come_with_blocks_photos_credit_and_embeds(): void
    {
        $this->importar();

        $post = Post::where('legacy_ref', 'antigo:10')->firstOrFail();
        $this->assertSame('Ponte nova é inaugurada na cidade', $post->title);
        $this->assertSame('Obras', $post->kicker);
        $this->assertSame('Educação', $post->category->name);
        $this->assertSame('Tucuruí', $post->location);
        $this->assertEqualsCanonicalizing(['Música', 'Tucuruí'], $post->tags->pluck('name')->all());
        $this->assertNotNull($post->cover_path);
        $this->assertSame('Reprodução', $post->cover_credit);
        $this->assertNull($post->cover_credit_position, 'usa a posição padrão do site');
        $this->assertSame('band', setting('site.etiqueta_posicao'), 'faixa embaixo, como o site antigo');
        $this->assertStringContainsString('Primeiro bloco', $post->body);
        $this->assertStringContainsString('alt="Publicidade"', $post->body, 'banner próprio da matéria vem junto');
        $this->assertMatchesRegularExpression('#<img src="/uploads/#', $post->body, 'foto do texto sem o domínio de quem importou');
        $this->assertStringNotContainsString('http://localhost', $post->body);
        $this->assertStringContainsString('data-credito="Prefeitura"', $post->body);
        $this->assertStringContainsString("aspas 'simples' e barra \\ invertida", $post->body);
        $this->assertStringContainsString('data-embed-url="https://www.youtube.com/watch?v=blnfpEB6TOg"', $post->body);
        $this->assertStringContainsString('data-embed-url="https://www.instagram.com/reel/CbAzG1oAd-Y/"', $post->body);
        $this->assertSame('2024-05-10 09:30', $post->published_at->format('Y-m-d H:i'));
        $this->get($post->url())->assertOk()->assertSee('Ponte nova é inaugurada', false);
    }

    public function test_video_posts_test_posts_and_inactive_posts(): void
    {
        $this->importar();

        $video = Post::where('legacy_ref', 'antigo:11')->firstOrFail();
        $this->assertSame('video', $video->type->value);
        $this->assertSame('https://www.youtube.com/watch?v=KWfafVUj3bw', $video->video_url);
        $this->assertNull($video->kicker);

        $this->assertNull(Post::where('legacy_ref', 'antigo:12')->first(), 'matéria de teste não entra');
        $this->assertSame(PostStatus::Archived, Post::where('legacy_ref', 'antigo:13')->first()->status);
        $this->assertStringContainsString('Texto do campo body', Post::where('legacy_ref', 'antigo:14')->first()->body);
    }

    public function test_team_banners_and_logos(): void
    {
        $this->importar();

        $this->assertTrue(User::where('email', 'editora@exemplo.com')->where('role', Role::Editor->value)->exists());
        $this->assertFalse(User::where('email', 'leitor@exemplo.com')->exists(), 'leitores não são migrados');
        $ad = Ad::where('name', 'Site antigo – HS_TOP_1')->firstOrFail();
        $this->assertSame('header_top', $ad->position);
        $this->assertSame('https://exemplo.com/anunciante', $ad->link_url);
        $this->assertFalse($ad->is_active, 'HS_TOP só aparecia numa página secundária: entra desligado');
        $a = Ad::where('name', 'Site antigo – A_1')->firstOrFail();
        $this->assertTrue($a->is_active, 'arquivo "A_1.webp" com letra maiúscula, como no site antigo');
        $this->assertSame('home_after_headline', $a->position);
        $this->assertSame('image', $a->type);
        $this->assertSame(2, Ad::count(), 'banner sem imagem ou de grupo desconhecido não entra');
        $this->assertNotNull(setting('site.logo'));
        $this->assertTrue(Category::where('name', 'Música')->exists());
    }

    public function test_every_byline_becomes_a_user(): void
    {
        $this->importar();

        $redacao = Post::where('legacy_ref', 'antigo:10')->first()->author;
        $this->assertSame('Redação Exemplo', $redacao->name);
        $this->assertSame(Role::Reporter, $redacao->role);
        $this->assertSame('Editora Exemplo', Post::where('legacy_ref', 'antigo:14')->first()->author->name, 'apelido acha a pessoa da equipe');
        $this->assertSame(1, User::where('name', 'Redação Exemplo')->count(), 'um usuário por assinatura');
    }

    public function test_team_logs_in_with_the_old_password(): void
    {
        $this->importar();

        $this->post('/entrar', ['email' => 'editora@exemplo.com', 'password' => 'senha-antiga-123'])->assertRedirect();
        $this->assertAuthenticatedAs(User::where('email', 'editora@exemplo.com')->first());
    }

    public function test_old_links_redirect_to_the_new_pages(): void
    {
        $this->importar();
        $post = Post::where('legacy_ref', 'antigo:10')->first();

        $this->get('/noticia.php?id=10')->assertStatus(301)->assertRedirect($post->url());
        $this->get('/materia.php?slug=ponte-nova-e-inaugurada-na-cidade')->assertRedirect($post->url());
        $this->get('/noticias.php?id=1')->assertRedirect(route('category.show', Category::where('name', 'Educação')->first()));
        $this->get('/index.php')->assertRedirect(route('home'));
        $this->get('/qualquer.php?id=99999')->assertRedirect(route('latest'));
        // formato real do site antigo: meusite.com.br/nome-da-materia (o .htaccess mandava para noticia.php?slug=)
        $this->get('/ponte-nova-e-inaugurada-na-cidade')->assertStatus(301)->assertRedirect($post->url());
        $this->get('/noticia.php?slug=ponte-nova-e-inaugurada-na-cidade')->assertRedirect($post->url());
        $this->get('/nome-que-nao-existe')->assertNotFound();
    }

    public function test_running_twice_does_not_duplicate(): void
    {
        $this->importar();
        $total = Post::count();
        $this->importar();

        $this->assertSame($total, Post::count());
        $this->assertSame(2, Ad::count());
    }

    public function test_photos_can_come_from_the_hosting_zip_or_a_subfolder(): void
    {
        // o .zip baixado da Hostinger: tudo dentro de public_html/, sem extrair
        $zip = sys_get_temp_dir().'/hs-site-'.uniqid().'.zip';
        $z = new \ZipArchive;
        $z->open($zip, \ZipArchive::CREATE);
        foreach (File::allFiles($this->pasta) as $f) {
            $z->addFile($f->getPathname(), 'public_html/'.str_replace('\\', '/', $f->getRelativePathname()));
        }
        $z->close();
        $this->artisan('portal:importar-sistema-antigo', ['sql' => base_path('tests/fixtures/legado-sistema-antigo.sql'), '--pasta' => $zip])->assertSuccessful();
        @unlink($zip);

        $post = Post::where('legacy_ref', 'antigo:10')->firstOrFail();
        $this->assertNotNull($post->cover_path, 'foto de capa saiu de dentro do zip');
        $this->assertStringContainsString('data-credito="Prefeitura"', $post->body);
        $this->assertSame(2, Ad::count());
        $this->assertSame([], glob(sys_get_temp_dir().'/antigo*') ?: [], 'temporários apagados');
    }

    public function test_photos_are_found_inside_a_subfolder(): void
    {
        $pai = sys_get_temp_dir().'/hs-pai-'.uniqid();
        File::makeDirectory($pai);
        File::copyDirectory($this->pasta, $pai.'/public_html');
        $this->artisan('portal:importar-sistema-antigo', ['sql' => base_path('tests/fixtures/legado-sistema-antigo.sql'), '--pasta' => $pai])->assertSuccessful();
        File::deleteDirectory($pai);

        $this->assertNotNull(Post::where('legacy_ref', 'antigo:10')->first()->cover_path);
    }
}
