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
use App\Models\Category;
use App\Models\Page;
use App\Services\AdService;
use App\Support\ConformidadeAdsense;
use App\Support\PaginasObrigatorias;
use App\Support\Settings;
use Tests\TestCase;

class ConformidadeAdsenseTest extends TestCase
{
    public function test_politica_de_privacidade_tem_todos_os_textos_exigidos_pelo_google(): void
    {
        Page::where('slug', 'politica-de-privacidade')->delete();
        PaginasObrigatorias::garantir();
        $html = $this->get('/pagina/politica-de-privacidade')->assertOk()->getContent();
        foreach (['visitas anteriores', 'Configurações de anúncios do Google', 'aboutads.info', 'policies.google.com/technologies/partner-sites', 'web beacons', 'endereço IP', 'LGPD', 'Preferências de cookies'] as $frase) {
            $this->assertStringContainsString($frase, $html, $frase);
        }
    }

    public function test_politica_propria_do_portal_nao_e_apagada_so_ganha_o_bloco_do_google(): void
    {
        Page::where('slug', 'politica-de-privacidade')->update(['body' => '<p>'.str_repeat('Texto próprio do portal sobre dados. ', 40).'</p>']);
        PaginasObrigatorias::garantir();
        PaginasObrigatorias::garantir(); // rodar de novo não duplica
        $corpo = (string) Page::where('slug', 'politica-de-privacidade')->value('body');
        $this->assertStringContainsString('Texto próprio do portal', $corpo);
        $this->assertSame(1, substr_count($corpo, PaginasObrigatorias::MARCA_GOOGLE));
        $this->assertTrue(PaginasObrigatorias::temFrasesGoogle($corpo));
    }

    public function test_paginas_de_exemplo_viram_texto_real_e_nao_sobra_placeholder(): void
    {
        Page::where('slug', 'expediente')->update(['body' => '<p><strong>Editor-chefe:</strong> nome do responsável</p>']);
        Page::where('slug', 'quem-somos')->update(['body' => '<p>Texto. Edite este texto em Painel › Páginas.</p>']);
        PaginasObrigatorias::garantir();
        foreach (['expediente', 'quem-somos', 'termos-de-uso', 'politica-de-privacidade'] as $slug) {
            $texto = strip_tags((string) Page::where('slug', $slug)->value('body'));
            $this->assertDoesNotMatchRegularExpression('/Edite este texto|nome do responsável|lorem ipsum|em construção/i', $texto, $slug);
            $this->assertGreaterThan(200, mb_strlen($texto), $slug);
        }
    }

    public function test_rodape_de_todas_as_paginas_tem_privacidade_termos_sobre_e_contato(): void
    {
        PaginasObrigatorias::garantir();
        Page::whereIn('slug', ['politica-de-privacidade', 'termos-de-uso', 'quem-somos'])->update(['show_in_footer' => false]);
        \Cache::flush();
        foreach (['/', '/contato', '/ultimas-noticias', '/pagina/termos-de-uso', '/envie-sua-noticia'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $rodape = substr($html, (int) strrpos($html, 'footer-legal') - 20);
            $this->assertStringContainsString('/pagina/politica-de-privacidade', $rodape, $url);
            $this->assertStringContainsString('/pagina/termos-de-uso', $rodape, $url);
            $this->assertStringContainsString('/pagina/quem-somos', $rodape, $url);
            $this->assertStringContainsString('/contato', $rodape, $url);
        }
    }

    public function test_paginas_publicas_nao_tem_links_internos_quebrados_nem_erro(): void
    {
        PaginasObrigatorias::garantir();
        $this->makePost();
        $visitadas = [];
        $fila = ['/'];
        while ($fila !== [] && count($visitadas) < 60) {
            $url = array_shift($fila);
            if (isset($visitadas[$url])) {
                continue;
            }
            $r = $this->get($url);
            $visitadas[$url] = $r->getStatusCode();
            $this->assertContains($r->getStatusCode(), [200, 301, 302], $url.' respondeu '.$r->getStatusCode());
            if ($r->getStatusCode() !== 200) {
                continue;
            }
            preg_match_all('#<a\s[^>]*href="(?:'.preg_quote(rtrim(url('/'), '/'), '#').')?(/[^"\#?]*)"#i', $r->getContent(), $m);
            foreach (array_unique($m[1]) as $href) {
                if (! preg_match('#^/(painel|entrar|sair|install|storage|go/|r/)#', $href) && ! isset($visitadas[$href])) {
                    $fila[] = $href;
                }
            }
        }
        $this->assertGreaterThan(8, count($visitadas));
    }

    public function test_sem_anuncio_em_paginas_sem_conteudo_e_em_editoria_restrita(): void
    {
        Settings::set(['ads.enabled' => true, 'ads.adsense_client' => 'ca-pub-1111111111111111', 'ads.adsense_auto' => true, 'ads.adsense_head' => true]);
        $topo = fn (string $html): bool => str_contains($html, 'adsbygoogle.js');

        $this->makePost();
        $this->assertTrue($topo($this->get('/ultimas-noticias')->getContent()), 'lista com matéria leva o código');
        foreach (['/pagina/politica-de-privacidade', '/contato', '/pagina/nao-existe-xyz', '/busca?q=zzzzqqqq', '/envie-sua-noticia'] as $url) {
            $this->assertFalse($topo($this->get($url)->getContent()), $url.' não pode ter anúncio');
        }

        $cat = Category::firstOrCreate(['slug' => 'armas-teste'], ['name' => 'Armas', 'position' => 99]);
        $cat->update(['no_ads' => true]);
        $post = $this->makePost(['category_id' => $cat->id]);
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringNotContainsString('data-ad=', $html);
        $this->assertFalse($post->fresh()->semAnuncios() === false);
    }

    public function test_adsense_nao_entra_em_popup_nem_em_faixa_fixa(): void
    {
        Settings::set(['ads.enabled' => true]);
        $popup = Ad::create(['name' => 'Pop', 'position' => 'popup', 'type' => 'adsense', 'adsense_slot' => '1234567890', 'device' => 'all']);
        $this->assertFalse(app(AdService::class)->posicaoPermite($popup));
        $proprio = Ad::create(['name' => 'Pop2', 'position' => 'popup', 'type' => 'html', 'html' => '<b>meu banner</b>', 'device' => 'all']);
        $this->assertTrue(app(AdService::class)->posicaoPermite($proprio));
        $camuflado = Ad::create(['name' => 'Pop3', 'position' => 'mobile_sticky', 'type' => 'html', 'html' => '<ins class="adsbygoogle"></ins>', 'device' => 'all']);
        $this->assertFalse(app(AdService::class)->posicaoPermite($camuflado));

        $this->actingAs($this->user(Role::SuperAdmin));
        $this->post('/painel/anuncios', ['name' => 'X', 'position' => 'popup', 'type' => 'adsense', 'adsense_slot' => '1234567890', 'device' => 'all', 'weight' => 1, 'is_active' => 1])
            ->assertSessionHasErrors('position');
    }

    public function test_quadro_de_conferencia_aparece_no_painel_e_aponta_pendencias(): void
    {
        PaginasObrigatorias::garantir();
        $itens = collect(ConformidadeAdsense::verificar());
        $this->assertSame('ok', $itens->firstWhere('titulo', 'Política de privacidade')['estado']);
        $this->assertTrue($itens->contains(fn ($i) => $i['estado'] === 'pendente' && str_contains($i['titulo'], 'CMP')));

        $this->actingAs($this->user(Role::SuperAdmin));
        $this->get('/painel/configuracoes/anuncios')->assertOk()->assertSee('Conferência das políticas do Google AdSense')->assertSee('Depende de você');
    }
}
