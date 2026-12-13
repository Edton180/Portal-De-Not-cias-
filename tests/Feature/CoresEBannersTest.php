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
use App\Support\AdSizes;
use App\Support\HtmlSanitizer;
use App\Support\Settings;
use Tests\TestCase;

class CoresEBannersTest extends TestCase
{
    public function test_cor_da_letra_e_do_fundo_passam_em_qualquer_cor_e_viram_hexadecimal(): void
    {
        $html = HtmlSanitizer::clean('<p>Abra <span style="color: rgb(255, 212, 0); background-color: #000;">a inscrição</span> agora e <span style="background-color:#12AbEf">veja</span></p>');
        $this->assertStringContainsString('<span style="color:#ffd400;background-color:#000000;">a inscrição</span>', $html);
        $this->assertStringContainsString('background-color:#12abef;', $html);
    }

    public function test_estilos_perigosos_ou_de_outro_tipo_sao_removidos(): void
    {
        $html = HtmlSanitizer::clean('<p><span style="position:fixed;top:0;color:red">a</span><span style="background:url(javascript:alert(1))">b</span><span style="color:expression(alert(1))">c</span><span onclick="x()" style="font-size:90px">d</span></p>');
        $this->assertStringNotContainsString('position', $html);
        $this->assertStringNotContainsString('javascript', $html);
        $this->assertStringNotContainsString('expression', $html);
        $this->assertStringNotContainsString('font-size', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('<span', $html);
        $this->assertStringContainsString('a', $html);
        $this->assertStringContainsString('d', $html);
    }

    public function test_texto_colorido_chega_na_materia_publicada(): void
    {
        $post = $this->makePost(['body' => HtmlSanitizer::clean('<p>Veja <span style="color:#1a73e8">este link</span></p>')]);
        $this->get($post->url())->assertOk()->assertSee('color:#1a73e8', false);
    }

    public function test_editor_tem_os_botoes_de_cor(): void
    {
        $js = file_get_contents(public_path('js/painel.js'));
        $this->assertStringContainsString("abrirCores('letra'", $js);
        $this->assertStringContainsString("abrirCores('fundo'", $js);
        $this->assertStringContainsString('type = \'color\'', $js);
    }

    public function test_banner_escolhe_o_tamanho_padrao_do_adsense_mais_parecido(): void
    {
        $this->assertSame(['largura' => 728, 'altura' => 90], array_intersect_key(AdSizes::maisParecido(1456, 180), ['largura' => 1, 'altura' => 1]));
        $this->assertSame(970, AdSizes::maisParecido(1940, 500)['largura']);
        $this->assertSame(336, AdSizes::maisParecido(1000, 830)['largura']);
        $this->assertSame(300, AdSizes::maisParecido(310, 258)['largura']);
        $this->assertSame(250, AdSizes::maisParecido(500, 500)['largura']);
        $this->assertSame(300, AdSizes::maisParecido(600, 1200)['largura']);
        $this->assertSame(320, AdSizes::maisParecido(640, 200)['largura']);
    }

    public function test_banner_cadastrado_sai_limitado_ao_tamanho_padrao_e_pode_desligar(): void
    {
        $ad = \App\Models\Ad::create(['name' => 'Quadrado', 'type' => 'image', 'position' => 'home_top', 'image_path' => 'ads/q.jpg', 'width' => 1080, 'height' => 1080, 'is_active' => true]);
        $html = app(\App\Services\AdService::class)->markup($ad);
        $this->assertStringContainsString('data-ad-size="250x250"', $html);
        $this->assertStringContainsString('max-width:250px', $html);
        Settings::set(['ads.padrao_adsense' => false]);
        $this->assertStringNotContainsString('data-ad-size', app(\App\Services\AdService::class)->markup($ad));
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->get('/painel/configuracoes/anuncios')->assertOk()->assertSee('name="ads[padrao_adsense]"', false);
    }
}
