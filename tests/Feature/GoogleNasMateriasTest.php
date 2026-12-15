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

class GoogleNasMateriasTest extends TestCase
{
    private const CLI = 'ca-pub-1111111111111111';

    /** Campos que a aba Anúncios sempre envia. */
    private function aba(array $extra = []): array
    {
        return ['ads' => array_merge(['inside_paragraph' => 3, 'inside_repeat' => 0, 'inside_list' => '', 'popup_hours' => 24], $extra)];
    }

    public function test_colar_o_codigo_do_google_salva_o_id_e_liga_o_codigo_no_topo(): void
    {
        $this->makePost(); // página sem matéria não leva anúncio (política do Google)
        $this->actingAs($this->user(Role::SuperAdmin));
        $codigo = '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='.self::CLI.'" crossorigin="anonymous"></script>';
        $this->put('/painel/configuracoes/anuncios', $this->aba(['google_codigo' => $codigo]))->assertSessionHasNoErrors();

        $this->assertSame(self::CLI, setting('ads.adsense_client'));
        $this->assertTrue((bool) setting('ads.adsense_head'));
        $html = $this->get('/ultimas-noticias')->getContent();
        $this->assertStringContainsString('adsbygoogle.js?client='.self::CLI, substr($html, 0, (int) strpos($html, '</head>')));
    }

    public function test_colar_a_metatag_ou_so_o_id_tambem_funciona_e_texto_sem_id_da_erro(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->put('/painel/configuracoes/anuncios', $this->aba(['google_codigo' => '<meta name="google-adsense-account" content="ca-pub-1234567890123456">']))->assertSessionHasNoErrors();
        $this->assertSame('ca-pub-1234567890123456', setting('ads.adsense_client'));

        $this->put('/painel/configuracoes/anuncios', $this->aba(['google_codigo' => 'pub-9999999999999999']))->assertSessionHasNoErrors();
        $this->assertSame('ca-pub-9999999999999999', setting('ads.adsense_client'));

        $this->put('/painel/configuracoes/anuncios', $this->aba(['google_codigo' => 'isto não tem id nenhum']))->assertSessionHasErrors('ads.google_codigo');
        $this->assertSame('ca-pub-9999999999999999', setting('ads.adsense_client'));
    }

    public function test_botao_liga_os_anuncios_automaticos_em_todas_as_materias(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->put('/painel/configuracoes/anuncios', $this->aba(['adsense_client' => self::CLI, 'auto_off_post' => '1']) + ['ligar_materias' => '1'])->assertSessionHasNoErrors();

        $this->assertTrue((bool) setting('ads.enabled'));
        $this->assertTrue((bool) setting('ads.adsense_auto'));
        $this->assertTrue((bool) setting('ads.adsense_head'));
        $this->assertFalse((bool) setting('ads.auto_off_post'));
        $this->assertSame(4, (int) setting('ads.inside_repeat'));

        $post = $this->makePost();
        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('adsbygoogle.js?client='.self::CLI, substr($html, 0, (int) strpos($html, '</head>')));
    }

    public function test_botao_sem_id_do_adsense_pede_o_id(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        Settings::set(['ads.adsense_client' => '']);
        $this->put('/painel/configuracoes/anuncios', $this->aba() + ['ligar_materias' => '1'])->assertSessionHasErrors('ads.adsense_client');
        $this->assertFalse((bool) setting('ads.adsense_auto'));
    }

    public function test_o_mesmo_bloco_pode_repetir_varias_vezes_dentro_da_materia(): void
    {
        Settings::set(['ads.adsense_client' => self::CLI, 'ads.inside_paragraph' => 1, 'ads.inside_repeat' => 2]);
        Ad::create(['name' => 'Dentro', 'position' => 'article_inside', 'type' => 'adsense', 'adsense_slot' => '1234567890', 'adsense_format' => 'fluid', 'device' => 'all']);
        $post = $this->makePost(['body' => '<p>1.</p><p>2.</p><p>3.</p><p>4.</p><p>5.</p><p>6.</p><p>7.</p>']);

        $html = $this->get($post->url())->assertOk()->getContent();
        // parágrafos 1, 3, 5 e 7: o mesmo anúncio quatro vezes
        $this->assertSame(4, substr_count($html, 'data-ad-slot="1234567890"'));
    }

    public function test_posicao_comum_continua_mostrando_o_mesmo_anuncio_so_uma_vez(): void
    {
        Ad::create(['name' => 'Lateral', 'position' => 'sidebar_top', 'type' => 'html', 'html' => '<i class="x-unico">oi</i>', 'device' => 'all']);
        $ads = app(\App\Services\AdService::class);
        $this->assertNotSame('', $ads->render('sidebar_top'));
        $this->assertSame('', $ads->render('sidebar_top'));
    }

    public function test_quadro_anuncios_nas_materias_avisa_quando_nao_ha_anuncio_e_conta_materias_sem_anuncio(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->makePost(['hide_ads' => true]);
        $this->get('/painel/configuracoes/anuncios')->assertOk()
            ->assertSee('Anúncios nas matérias')
            ->assertSee('Colar o código do Google')
            ->assertSee('hoje as matérias estão sem nenhum anúncio')
            ->assertSee('Ligar anúncios do Google em todas as matérias')
            ->assertSee('1</b> matéria(s) estão com os anúncios desligados', false);

        Settings::set(['ads.adsense_client' => self::CLI, 'ads.adsense_auto' => true]);
        $cob = app(\App\Services\AdService::class)->coberturaDasMaterias();
        $this->assertTrue($cob['auto']);
        $this->assertFalse($cob['sem_anuncio']);
        $this->assertSame('só depois do parágrafo 3', $cob['dentro']);
    }

    public function test_manual_tem_o_capitulo_da_licenca_do_google(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->get('/painel/manual')->assertOk()->assertSee('id="google-adsense"', false)->assertSee('Licença e verificação do Google AdSense')->assertSee('Colar o código do Google');
    }

    public function test_ads_txt_responde_direto_mesmo_com_redirecionamento_de_endereco_ligado(): void
    {
        Settings::set(['site.canonical_redirect' => true, 'site.url' => 'https://www.exemplo.com.br', 'ads.adsense_client' => self::CLI]);

        $this->get('http://exemplo.com.br/ultimas-noticias')->assertStatus(301);
        $this->get('http://exemplo.com.br/ads.txt')->assertOk()->assertSee('google.com, pub-1111111111111111, DIRECT, f08c47fec0942fa0', false);
    }

    public function test_migracao_devolve_o_prefixo_e_o_nome_dos_banners_se_a_1_9_24_ja_tinha_rodado(): void
    {
        $voltar = $this->makePost();
        $ok = $this->makePost();
        $semRef = $this->makePost();
        \DB::table('posts')->where('id', $voltar->id)->update(['legacy_ref' => 'antigo:77']);
        \DB::table('posts')->where('id', $ok->id)->update(['legacy_ref' => 'portalhs:5']);
        Ad::create(['name' => 'Site antigo – HS_TOP_1', 'position' => 'header_top', 'type' => 'html', 'html' => '<i>x</i>', 'device' => 'all']);
        Ad::create(['name' => 'Banner comum', 'position' => 'header_top', 'type' => 'html', 'html' => '<i>y</i>', 'device' => 'all']);

        $migracao = require base_path('database/migrations/2026_12_14_000004_restore_legacy_names.php');
        $migracao->up();
        $migracao->up(); // rodar duas vezes não muda nada

        $this->assertSame('portalhs:77', $voltar->fresh()->legacy_ref);
        $this->assertSame('portalhs:5', $ok->fresh()->legacy_ref);
        $this->assertNull($semRef->fresh()->legacy_ref);
        $this->assertNotNull(Ad::where('name', 'Portal HS antigo – HS_TOP_1')->first());
        $this->assertNotNull(Ad::where('name', 'Banner comum')->first());
    }
}
