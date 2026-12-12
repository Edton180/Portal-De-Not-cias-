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
}
