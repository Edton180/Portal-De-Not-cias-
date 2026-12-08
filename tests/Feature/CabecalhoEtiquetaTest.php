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
use App\Support\HtmlSanitizer;
use App\Support\Settings;
use Database\Seeders\DemoSeeder;
use Tests\TestCase;

class CabecalhoEtiquetaTest extends TestCase
{
    public function test_header_can_show_only_the_site_name_even_with_a_logo(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.logo' => 'marca/logo.png', 'site.cabecalho_modo' => 'nome']);

        $html = $this->get('/')->assertOk()->getContent();
        $cabecalho = substr($html, (int) strpos($html, '<a class="brand '), 400);
        $this->assertStringContainsString('<span class="brand-text">', $cabecalho);
        $this->assertStringNotContainsString('marca/logo.png', $cabecalho);
    }

    public function test_header_can_show_logo_with_a_side_logo_and_name(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.logo' => 'marca/logo.png', 'site.logo_lateral' => 'marca/corrido.png', 'site.cabecalho_modo' => 'logo_nome']);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('marca/logo.png', $html);
        $this->assertStringContainsString('class="brand-lateral"', $html);
        $this->assertStringContainsString('<span class="brand-text">', $html);
    }

    public function test_site_name_goes_beside_the_logo_or_below_it(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.logo' => 'marca/logo.png', 'site.cabecalho_modo' => 'logo_nome']);
        $this->assertStringContainsString('class="brand brand-lado"', $this->get('/')->getContent(), 'padrão: nome na frente do logo');

        $this->actingAs($this->user())->put('/painel/configuracoes/marca', ['cabecalho_nome_posicao' => 'embaixo'])->assertRedirect();
        $this->assertSame('embaixo', Settings::get('site.cabecalho_nome_posicao'));
        Settings::flush();
        $this->assertStringContainsString('class="brand brand-embaixo"', $this->get('/')->getContent());

        $this->put('/painel/configuracoes/marca', ['cabecalho_nome_posicao' => 'xx'])->assertSessionHasErrors('cabecalho_nome_posicao');
    }

    public function test_etiqueta_colors_are_written_as_css_variables(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.etiqueta_fundo' => '#c4170c', 'site.etiqueta_texto' => '#fff8e1']);

        $this->get('/')->assertOk()->assertSee('--etiq-bg:#c4170c', false)->assertSee('--etiq-txt:#fff8e1', false);
    }

    public function test_body_image_keeps_its_tag_text_and_drops_markup(): void
    {
        $html = HtmlSanitizer::clean('<figure data-credito="<b>Reprodução</b> Globo"><img src="/uploads/x.jpg" alt=""></figure>');
        $this->assertStringContainsString('data-credito="Reprodução Globo"', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    public function test_empty_tag_text_is_not_saved(): void
    {
        $html = HtmlSanitizer::clean('<figure data-credito="   "><img src="/uploads/x.jpg" alt=""></figure>');
        $this->assertStringNotContainsString('data-credito', $html);
    }

    public function test_settings_form_saves_the_header_and_tag_options(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin))
            ->put('/painel/configuracoes/marca', ['cabecalho_modo' => 'logo_nome', 'etiqueta_fundo' => '#112233', 'etiqueta_texto' => '#ffffff'])
            ->assertSessionHasNoErrors();

        $this->assertSame('logo_nome', Settings::get('site.cabecalho_modo'));
        $this->assertSame('#112233', Settings::get('site.etiqueta_fundo'));
    }

    public function test_settings_reject_an_invalid_color(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin))
            ->put('/painel/configuracoes/marca', ['etiqueta_fundo' => 'vermelho'])
            ->assertSessionHasErrors('etiqueta_fundo');
    }
}
