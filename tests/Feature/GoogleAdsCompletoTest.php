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
use App\Models\Ad;
use App\Support\Settings;
use Tests\TestCase;

class GoogleAdsCompletoTest extends TestCase
{
    private const CLI = 'ca-pub-1111111111111111';

    private function topo(string $url = '/ultimas-noticias'): string
    {
        $html = $this->get($url)->assertOk()->getContent();

        return substr($html, 0, (int) strpos($html, '</head>'));
    }

    public function test_metatag_de_verificacao_sempre_vai_no_topo_quando_ha_id(): void
    {
        $this->assertStringNotContainsString('google-adsense-account', $this->topo());
        Settings::set(['ads.adsense_client' => self::CLI]);
        $head = $this->topo();
        $this->assertStringContainsString('<meta name="google-adsense-account" content="'.self::CLI.'">', $head);
        $this->assertStringNotContainsString('adsbygoogle.js', $head);
    }

    public function test_codigo_do_adsense_no_topo_para_verificar_o_site(): void
    {
        $this->makePost(); // página sem matéria não leva anúncio (política do Google)
        Settings::set(['ads.adsense_client' => self::CLI, 'ads.adsense_head' => true]);
        $html = $this->get('/ultimas-noticias')->getContent();
        $this->assertStringContainsString('adsbygoogle.js?client='.self::CLI, substr($html, 0, (int) strpos($html, '</head>')));
        $this->assertSame(1, substr_count($html, 'adsbygoogle.js?client='));
    }

    public function test_anuncio_do_tipo_automatico_liga_o_codigo_no_topo_e_respeita_aparelho_e_pagina(): void
    {
        $this->makePost(); // página sem matéria não leva anúncio (política do Google)
        Settings::set(['ads.adsense_client' => self::CLI]);
        Ad::create(['name' => 'Auto', 'position' => 'auto_google', 'type' => 'auto', 'device' => 'desktop']);
        $this->assertStringContainsString('adsbygoogle.js', $this->topo());
        $this->assertStringNotContainsString('adsbygoogle.js', (function () {
            $html = $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile Safari')->get('/ultimas-noticias')->getContent();

            return substr($html, 0, (int) strpos($html, '</head>'));
        })());
        Settings::set(['ads.auto_off_list' => true]);
        $this->assertStringNotContainsString('adsbygoogle.js', $this->topo());
    }

    public function test_formatos_do_adsense_geram_o_codigo_certo(): void
    {
        Settings::set(['ads.adsense_client' => self::CLI]);
        $mk = fn (array $a) => app(\App\Services\AdService::class)->markup(new Ad(array_merge(['type' => 'adsense', 'adsense_slot' => '1234567890'], $a)));
        $this->assertStringContainsString('data-ad-layout-key="-fb5w4e-db86"', $mk(['adsense_format' => 'infeed', 'adsense_layout_key' => '-fb5w4e-db86']));
        $this->assertStringContainsString('data-ad-format="autorelaxed"', $mk(['adsense_format' => 'autorelaxed']));
        $this->assertStringContainsString('data-ad-layout="in-article"', $mk(['adsense_format' => 'fluid']));
        $fixo = $mk(['adsense_format' => 'fixed', 'width' => 300, 'height' => 250]);
        $this->assertStringContainsString('display:inline-block;width:300px;height:250px', $fixo);
        $this->assertStringNotContainsString('data-ad-format', $fixo);
        $this->assertStringContainsString('data-full-width-responsive="true"', $mk(['adsense_format' => 'horizontal']));
    }

    public function test_colar_o_codigo_do_bloco_preenche_tudo_e_tipo_automatico_forca_a_posicao(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $base = ['name' => 'Bloco colado', 'position' => 'sidebar_top', 'type' => 'image', 'device' => 'all', 'weight' => 1, 'is_active' => 1];
        $this->post('/painel/anuncios', $base + [
            'adsense_code' => '<ins class="adsbygoogle" style="display:block" data-ad-client="'.self::CLI.'" data-ad-slot="5551234567" data-ad-format="autorelaxed"></ins><script>(adsbygoogle = window.adsbygoogle || []).push({});</script>',
        ])->assertSessionHasNoErrors();
        $ad = Ad::where('name', 'Bloco colado')->firstOrFail();
        $this->assertSame('adsense', $ad->type);
        $this->assertSame('5551234567', $ad->adsense_slot);
        $this->assertSame('autorelaxed', $ad->adsense_format);

        $this->post('/painel/anuncios', ['name' => 'Autos', 'position' => 'header_top', 'type' => 'auto', 'device' => 'all', 'weight' => 1, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('auto_google', Ad::where('name', 'Autos')->value('position'));

        $this->post('/painel/anuncios', ['name' => 'Errado', 'position' => 'auto_google', 'type' => 'html', 'html' => '<p>x</p>', 'device' => 'all', 'weight' => 1])->assertSessionHasErrors('position');
        $this->post('/painel/anuncios', ['name' => 'Infeed', 'position' => 'list_inside', 'type' => 'adsense', 'adsense_slot' => '1234567890', 'adsense_format' => 'infeed', 'device' => 'all', 'weight' => 1])->assertSessionHasErrors('adsense_layout_key');
    }

    public function test_painel_mostra_conferencia_do_adsense_e_opcoes(): void
    {
        Settings::set(['ads.adsense_client' => self::CLI]);
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->get('/painel/configuracoes/anuncios')->assertOk()->assertSee('Conferência do AdSense')->assertSee('name="ads[adsense_head]"', false)->assertSee('f08c47fec0942fa0');
        $this->get('/painel/anuncios/create')->assertOk()->assertSee('Anúncios automáticos do Google')->assertSee('Conteúdo relacionado (multiplex)');
    }
}
