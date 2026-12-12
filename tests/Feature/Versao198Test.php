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
use App\Support\Settings;
use Tests\TestCase;

class Versao198Test extends TestCase
{
    public function test_visibilidade_da_letra_padrao_do_site_e_por_foto(): void
    {
        Settings::set(['site.etiqueta_texto_opacidade' => 70]);
        $this->assertStringContainsString('--etiq-top:70%', $this->get('/')->assertOk()->getContent());
        $post = $this->makePost(['body' => '<figure data-credito="F" data-credito-opac-txt="40"><img src="/uploads/a.jpg" alt=""></figure>']);
        $this->assertStringContainsString('--etiq-top:40%', app(\App\Services\ContentRenderer::class)->render($post));
    }

    public function test_visibilidade_da_capa_vale_sem_marcar_cores_proprias_e_padrao_nao_e_gravado(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        Settings::set(['site.etiqueta_opacidade' => 80]);
        $post = $this->makePost(['body' => '<p>x</p>']);
        $base = ['title' => $post->title, 'body' => '<p>x</p>', 'action' => 'publish', 'type' => 'news', 'category_id' => $post->category_id, 'cover_credit' => 'Foto'];
        $this->put('/painel/noticias/'.$post->id, $base + ['cover_credit_opacity' => 30, 'cover_credit_text_opacity' => 55])->assertSessionHasNoErrors();
        $p = $post->fresh();
        $this->assertSame(30, $p->cover_credit_opacity);
        $this->assertSame(55, $p->cover_credit_text_opacity);
        $this->put('/painel/noticias/'.$post->id, $base + ['cover_credit_opacity' => 80, 'cover_credit_text_opacity' => 100])->assertSessionHasNoErrors();
        $this->assertNull($post->fresh()->cover_credit_opacity);
        $this->assertNull($post->fresh()->cover_credit_text_opacity);
    }

    public function test_logo_do_tema_hs_sem_moldura_e_faixa_do_celular_some(): void
    {
        $css = (string) file_get_contents(public_path('css/site.css'));
        $this->assertStringNotContainsString('theme-hs .site-header .brand img', $css);
        $this->assertStringContainsString('body .site-header .brand img,body .footer-brand img{background:none!important', $css);
        $this->assertStringContainsString('border-radius:50%;background:var(--c-primary)', $css);
    }

    public function test_fonte_e_tamanho_ficam_acima_do_texto_no_editor(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $post = $this->makePost(['body' => '<p>x</p>']);
        $html = $this->get('/painel/noticias/'.$post->id.'/edit')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'name="body"'), strpos($html, 'name="font_family"'));
    }

    public function test_data_vai_para_o_rodape_e_nao_ha_faixa_no_topo(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('class="topbar"', $html);
        $this->assertGreaterThan(strpos($html, '<footer'), strpos($html, 'topbar-date'));
    }
}
