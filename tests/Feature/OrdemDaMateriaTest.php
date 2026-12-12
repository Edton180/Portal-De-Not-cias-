<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Tests\Feature;

use App\Models\Ad;
use Tests\TestCase;

class OrdemDaMateriaTest extends TestCase
{
    public function test_assinatura_data_e_compartilhar_ficam_no_fim_da_materia(): void
    {
        $post = $this->makePost(['title' => 'Titulo da ordem', 'body' => '<p>CORPO-DA-MATERIA</p>']);
        $html = $this->get($post->url())->assertOk()->getContent();

        $corpo = strpos($html, 'class="post-body');
        $this->assertNotFalse($corpo);
        $this->assertGreaterThan($corpo, strpos($html, 'class="byline"'), 'a assinatura vem depois do texto');
        $this->assertSame(1, substr_count($html, 'class="byline"'));
        $this->assertLessThan($corpo, strpos($html, 'class="post-title"'));
    }

    public function test_novas_posicoes_de_anuncio_existem_e_banner_do_topo_vem_depois_do_cabecalho(): void
    {
        foreach (['article_top', 'article_related', 'sidebar_bottom', 'list_bottom', 'footer_bottom'] as $k) {
            $this->assertArrayHasKey($k, config('ads.positions'));
        }
        $this->assertStringContainsString('logo abaixo', config('ads.positions.header_top.label'));
        $layout = (string) file_get_contents(resource_path('views/site/layouts/app.blade.php'));
        $this->assertGreaterThan(strpos($layout, '</header>'), strpos($layout, "@ad('header_top')"));
    }

    public function test_topo_nao_repete_o_rodape_e_login_fica_no_rodape_com_chave(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('topbar-social', $html);
        $this->assertStringNotContainsString('topbar-login', $html);
        $this->assertStringNotContainsString('topbar-links', $html);
        $this->assertStringContainsString('footer-login', $html);

        \App\Support\Settings::set(['ui.show_login' => false]);
        $this->get('/')->assertOk()->assertDontSee('footer-login');
        $this->get('/entrar')->assertOk();
    }

    public function test_script_da_limpeza_de_fotos_fica_em_arquivo_e_nao_na_pagina(): void
    {
        $this->assertStringNotContainsString('<script>', (string) file_get_contents(resource_path('views/admin/fotos/index.blade.php')));
        $this->assertStringContainsString("getElementById('fotos-limpeza')", (string) file_get_contents(public_path('js/painel.js')));
    }
}
