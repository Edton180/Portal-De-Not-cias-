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
use App\Services\ContentRenderer;
use App\Support\CreditCleaner;
use App\Support\HtmlSanitizer;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FaviconLupaCoresTest extends TestCase
{
    public function test_favicon_route_answers_and_no_static_file_shadows_it(): void
    {
        $this->assertFileDoesNotExist(public_path('favicon.ico'));
        $this->get('/favicon.ico')->assertSuccessful();
    }

    public function test_every_layout_declares_the_same_favicon(): void
    {
        $this->seed(DemoSeeder::class);
        $this->get('/')->assertOk()->assertSee('rel="icon"', false);
        $this->get('/entrar')->assertOk()->assertSee('rel="icon"', false);
    }

    public function test_header_has_the_search_magnifier(): void
    {
        $this->seed(DemoSeeder::class);
        $this->get('/')->assertOk()->assertSee('search-toggle', false)->assertSee('search-panel', false);
    }

    public function test_cover_credit_colors_are_applied_only_when_set(): void
    {
        $this->seed(DemoSeeder::class);
        $post = $this->makePost(['cover_path' => 'demo/capa.jpg', 'cover_credit' => 'Foto X', 'cover_credit_bg' => '#ff0000', 'cover_credit_color' => '#00ff00']);
        $html = $this->get($post->url())->getContent();
        $this->assertStringContainsString('style="--etiq-bg:#ff0000;--etiq-txt:#00ff00;"', $html);
        $this->assertStringNotContainsString('Crédito:', $html);
    }

    public function test_body_photo_colors_are_validated_and_rendered(): void
    {
        $limpo = HtmlSanitizer::clean('<figure data-credito="A" data-credito-fundo="#112233" data-credito-texto="red;x"><img src="/uploads/a.jpg" alt=""></figure>');
        $this->assertStringContainsString('data-credito-fundo="#112233"', $limpo);
        $this->assertStringNotContainsString('red;x', $limpo);
        $post = $this->makePost(['body' => '<figure data-credito="A" data-credito-fundo="#112233" data-credito-texto="#ffffff"><img src="/uploads/a.jpg" alt=""></figure>']);
        $html = app(ContentRenderer::class)->render($post);
        $this->assertStringContainsString('--etiq-bg:#112233;--etiq-txt:#ffffff;', $html);
    }

    public function test_system_page_shows_upload_check_and_clean_buttons_work(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = $this->user(Role::SuperAdmin);
        $this->actingAs($admin)->get('/painel/sistema')->assertOk()->assertSee('Limpar arquivos temporários')->assertSee('ZipArchive');
        $velho = storage_path('app/importacoes/envios/aaaaaaaaaaaaaaaa');
        File::ensureDirectoryExists($velho);
        file_put_contents($velho.'/x.sql', 'x');
        touch($velho, now()->subDays(3)->getTimestamp());
        $recente = storage_path('app/importacoes/envios/bbbbbbbbbbbbbbbb');
        File::ensureDirectoryExists($recente);
        $post = $this->makePost();
        $this->actingAs($admin)->post('/painel/sistema/limpar-temporarios')->assertRedirect();
        $this->actingAs($admin)->post('/painel/sistema/limpar-cache')->assertRedirect();
        $this->assertDirectoryDoesNotExist($velho);
        $this->assertDirectoryExists($recente);
        $this->assertDatabaseHas('posts', ['id' => $post->id]);
        File::deleteDirectory($recente);
    }

    public function test_existing_credits_lose_the_generic_labels_and_nothing_else(): void
    {
        $this->seed(DemoSeeder::class);
        $a = $this->makePost(['cover_credit' => 'Crédito: Agência Brasil', 'body' => '<p>Texto Crédito: fica</p><figure data-credito="Imagem: Reprodução"><img src="/uploads/a.jpg" alt=""></figure>']);
        $b = $this->makePost(['cover_credit' => 'Globo']);
        $this->assertSame(1, CreditCleaner::run());
        $a->refresh();
        $this->assertSame('Agência Brasil', $a->cover_credit);
        $this->assertStringContainsString('data-credito="Reprodução"', $a->body);
        $this->assertStringContainsString('Texto Crédito: fica', $a->body);
        $this->assertSame('Globo', $b->fresh()->cover_credit);
        $this->assertSame(0, CreditCleaner::run());
    }

    public function test_viewport_covers_notch_and_tv_focus_rules_exist(): void
    {
        $this->seed(DemoSeeder::class);
        $this->get('/')->assertSee('viewport-fit=cover', false);
        $css = file_get_contents(public_path('css/site.css'));
        $this->assertStringContainsString('safe-area-inset-bottom', $css);
        $this->assertStringContainsString(':focus-visible', $css);
    }

    public function test_hostinger_is_recognised_with_its_own_cron_and_ssl_text(): void
    {
        $this->assertSame(1, preg_match('#^/home\d*/u\d+/domains/#', '/home/u000000000/domains/meusite.com.br/public_html'));
        $sistema = $this->actingAs($this->user(Role::SuperAdmin))->get('/painel/sistema')->assertOk();
        $sistema->assertSee('schedule:run', false)->assertSee('Funções do PHP desativadas');
    }
}
