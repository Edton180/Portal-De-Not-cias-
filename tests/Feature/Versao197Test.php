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

class Versao197Test extends TestCase
{
    public function test_nao_existe_mais_a_palavra_publicidade_em_cima_dos_anuncios(): void
    {
        @mkdir(public_path('uploads/banners'), 0755, true);
        $path = 'banners/teste-'.uniqid().'.gif';
        file_put_contents(public_path('uploads/'.$path), base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
        $ad = Ad::create(['name' => 'Banner', 'position' => 'sidebar_top', 'type' => 'image', 'image_path' => $path, 'link_url' => 'https://example.com', 'width' => 300, 'height' => 250]);
        $html = $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/ultimas-noticias')->assertOk()->getContent();
        $this->assertStringContainsString('data-ad="'.$ad->id.'"', $html);
        $this->assertStringNotContainsString('Publicidade', $html);
        $this->assertStringNotContainsString('ad-label', $html);
    }

    public function test_tema_hs_e_copia_do_horizonte_com_cabecalho_azul(): void
    {
        $h = config('themes.themes.horizonte') ?? config('themes.presets.horizonte');
        $hs = config('themes.themes.hs') ?? config('themes.presets.hs');
        $this->assertNotNull($hs);
        foreach (['primary', 'accent', 'bg', 'nav_bg', 'footer_bg'] as $c) {
            $this->assertSame($h['colors'][$c], $hs['colors'][$c]);
        }
        $this->assertSame($hs['colors']['primary'], $hs['colors']['header_bg']);
        $this->assertSame('#ffffff', $hs['colors']['header_text']);
        $this->assertSame($h['layout'], $hs['layout']);
    }

    public function test_cor_do_nome_e_opacidade_da_etiqueta_aplicadas_no_site(): void
    {
        Settings::set(['site.nome_cor' => '#112233', 'site.etiqueta_opacidade' => 60]);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('--brand-color:#112233', $html);
        $this->assertStringContainsString('--etiq-op:60%', $html);
    }

    public function test_fonte_e_tamanho_por_materia_e_padrao_do_site(): void
    {
        $post = $this->makePost(['body' => '<p>texto</p>']);
        Settings::set(['typo.post_font' => 'serif', 'typo.post_size' => 20]);
        $this->assertStringContainsString('font-size:20px', $this->get($post->url())->assertOk()->getContent());
        $post->forceFill(['font_family' => 'mono', 'font_size' => 24])->saveQuietly();
        $html = $this->get($post->url())->getContent();
        $this->assertStringContainsString('font-size:24px', $html);
        $this->assertStringContainsString('Courier New', $html);
    }

    public function test_painel_salva_fonte_da_materia_e_opacidade_da_capa(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $post = $this->makePost(['body' => '<p>x</p>']);
        $this->put('/painel/noticias/'.$post->id, [
            'title' => $post->title, 'body' => '<p>x</p>', 'action' => 'publish', 'type' => 'news', 'category_id' => $post->category_id,
            'font_family' => 'georgia', 'font_size' => 22, 'cover_credit_custom' => 1, 'cover_credit_bg' => '#000000', 'cover_credit_color' => '#ffffff', 'cover_credit_opacity' => 40,
        ])->assertSessionHasNoErrors();
        $p = $post->fresh();
        $this->assertSame('georgia', $p->font_family);
        $this->assertSame(22, $p->font_size);
        $this->assertSame(40, $p->cover_credit_opacity);
    }

    public function test_credito_dentro_do_texto_aceita_opacidade_e_rejeita_valor_ruim(): void
    {
        $render = fn (string $o) => app(\App\Services\ContentRenderer::class)->render($this->makePost(['body' => \App\Support\HtmlSanitizer::clean('<figure data-credito="Foto" data-credito-fundo="#ff0000" data-credito-opac="'.$o.'"><img src="/uploads/x.webp" alt=""></figure>')]));
        $this->assertStringContainsString('--etiq-op:35%', (string) $render('35'));
        $this->assertStringNotContainsString('--etiq-op', (string) $render('999'));
    }
}
