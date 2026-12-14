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

    public function test_capa_sem_fundo_desfocado_e_cantos_retos(): void
    {
        $css = (string) file_get_contents(public_path('css/site.css'));
        // sem fundo desfocado atrás das fotos (o estilo "Vidro" do player usa backdrop-filter, que é outra coisa)
        $this->assertSame(0, preg_match('/(?<![\w-])filter:blur\(/', $css));
        $this->assertStringContainsString('body{--radius:0px', $this->get('/')->assertOk()->getContent());
        Settings::set(['ui.cantos_retos' => false]);
        $this->assertStringNotContainsString('body{--radius:0px', $this->get('/')->getContent());
    }

    public function test_nome_da_categoria_nao_repete_na_materia(): void
    {
        $post = $this->makePost(['body' => '<p>x</p>']);
        $html = $this->get($post->url())->assertOk()->getContent();
        $nome = preg_quote($post->category->name, '/');
        $this->assertSame(0, preg_match('/<span class="kicker">\s*'.$nome.'\s*<\/span>/iu', $html));
    }

    public function test_estilo_do_card_padrao_do_site_e_por_materia(): void
    {
        $post = $this->makePost(['body' => '<p>x</p>', 'card_estilo' => null]);
        $this->assertNull($post->fresh()->card_estilo);
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->put('/painel/configuracoes/botoes', ['ui' => ['card_estilo' => 'separado', 'cantos_retos' => '1']]);
        $post->update(['card_estilo' => 'sobre']);
        $this->assertSame('sobre', $post->fresh()->card_estilo);
    }

    public function test_redes_sociais_no_fim_da_materia_com_titulo_editavel(): void
    {
        Settings::set(['social.instagram' => 'https://instagram.com/portal', 'social.titulo' => 'Siga o Portal']);
        $post = $this->makePost(['body' => '<p>x</p>']);
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('class="post-redes"', $html);
        $this->assertStringContainsString('Siga o Portal', $html);
        Settings::set(['ui.redes_materia' => false]);
        $this->assertStringNotContainsString('class="post-redes"', $this->get($post->url())->getContent());
    }

    public function test_fotos_dos_cards_na_proporcao_original(): void
    {
        $css = (string) file_get_contents(public_path('css/site.css'));
        $this->assertStringContainsString('.card-img img{position:relative;display:block;width:100%;height:auto', $css);
        $this->assertStringNotContainsString('.card-img{position:relative;display:block;overflow:hidden;border-radius:var(--radius);background:var(--c-surface);aspect-ratio', $css);
        $this->assertStringNotContainsString('grid-template-rows:240px', $css);
    }

    public function test_linha_fina_texto_fixo_final_e_espacos_do_logo(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->put('/painel/configuracoes/conteudo', [
            'comments' => ['mode' => 'native', 'moderation' => 'first'], 'home' => ['most_read_days' => 7], 'post' => ['related_count' => 4],
            'typo' => ['sub_size' => 24, 'sub_font' => ''],
            'site' => ['fim_ativo' => '1', 'fim_texto' => 'Meu Portal - Você por Dentro da Notícia!', 'fim_negrito' => '1', 'fim_fundo' => '#0b57d0', 'fim_cor' => '#ffffff'],
            'site.fim_ativo' => '1', 'site.fim_negrito' => '1',
        ])->assertSessionHasNoErrors();
        $post = $this->makePost(['body' => '<p>x</p>', 'subtitle' => 'Linha fina']);
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('font-size:24px', $html);
        $this->assertStringContainsString('class="post-fim"', $html);
        $this->assertStringContainsString('Você por Dentro da Notícia!', $html);

        // matéria que já traz o texto no corpo: não duplica, e o parágrafo existente ganha o mesmo visual (sem mexer no banco)
        $dup = $this->makePost(['body' => '<p>Texto.</p><p><strong>Meu Portal – você por dentro da notícia</strong></p>']);
        $h = $this->get($dup->url())->getContent();
        $this->assertSame(1, substr_count($h, 'class="post-fim"'));
        $this->assertStringContainsString('background:#0b57d0', $h);
        $this->assertMatchesRegularExpression('/class="post-fim"[^>]*>Meu Portal – você por dentro da notícia<\/p>/u', $h);
        $this->assertStringContainsString('<strong>Meu Portal', $dup->fresh()->body);

        $post->update(['sub_font_size' => 30]);
        $this->assertStringContainsString('font-size:30px', $this->get($post->url())->getContent());

        Settings::set(['site.gap_pc' => 'extra', 'site.gap_cel' => 'grande']);
        $home = $this->get('/')->getContent();
        $this->assertStringContainsString('--gap-d:48px', $home);
        $this->assertStringContainsString('--gap-c:24px', $home);
    }

    public function test_logo_centralizado_por_aparelho(): void
    {
        Settings::set(['site.alinha_cel' => 'centro', 'site.alinha_pc' => 'esquerda', 'site.alinha_tab' => 'centro']);
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/<body class="([^"]*)"/', $html, $m);
        $this->assertStringContainsString('logo-centro-cel', $m[1]);
        $this->assertStringContainsString('logo-centro-tab', $m[1]);
        $this->assertStringNotContainsString('logo-centro-pc', $m[1]);
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->put('/painel/configuracoes/marca', ['site' => ['name' => 'Portal'], 'alinha_pc' => 'centro', 'alinha_cel' => 'invalido', 'gap_tab' => 'grande'])->assertSessionHasNoErrors();
        $this->assertSame('centro', setting('site.alinha_pc'));
        $this->assertSame('esquerda', setting('site.alinha_cel'));
        $this->assertSame('grande', setting('site.gap_tab'));
    }

    public function test_titulo_sobre_a_foto_nao_e_cortado(): void
    {
        $css = (string) file_get_contents(public_path('css/site.css'));
        $this->assertStringContainsString('.card-overlay.has-img{display:grid}', $css);
        $this->assertStringContainsString('.card-overlay.has-img .card-body{grid-area:1/1;position:relative', $css);
        $this->assertStringContainsString('.card-overlay .card-title{overflow-wrap:break-word', $css);
    }
}
