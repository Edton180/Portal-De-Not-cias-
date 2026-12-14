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
use App\Support\Verificacao;
use Tests\TestCase;

class VerificacaoDoSiteTest extends TestCase
{
    public function test_metas_aceitas_e_recusadas(): void
    {
        $r = Verificacao::metas("<meta name=\"abc-verificacao\" content=\"xyz123\">\n<meta property='og:x' content='y'/>\n<script>alert(1)</script>\n<meta name=\"a\" content=\"<b>\">");
        $this->assertCount(2, $r['validas']);
        $this->assertCount(2, $r['recusadas']);
    }

    public function test_arquivos_de_verificacao_validos_e_protegidos(): void
    {
        $r = Verificacao::arquivos("google1a2b3c.html\nmeu-codigo.txt => abc123\nrobots.txt => x\n../etc.html");
        $this->assertSame('google-site-verification: google1a2b3c.html', $r['arquivos']['google1a2b3c.html']);
        $this->assertSame('abc123', $r['arquivos']['meu-codigo.txt']);
        $this->assertCount(2, $r['recusados']);
    }

    public function test_codigos_vao_no_topo_e_arquivos_sao_servidos(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->put('/painel/configuracoes/seo', ['seo' => [
            'facebook_verification' => 'fbcode123', 'pinterest_verification' => 'pin456', 'yandex_verification' => 'yan789', 'tiktok_verification' => 'tik000',
            'google_verification' => 'goo111', 'verify_meta' => '<meta name="outro-servico" content="zzz999">',
            'verify_files' => "google9f8e7d6c5b4a.html\nbing.xml => <users><user>ABC</user></users>",
        ]])->assertSessionHasNoErrors();
        auth()->logout();
        $this->flushSession();
        $html = $this->get('/ultimas-noticias')->getContent();
        $topo = substr($html, 0, (int) strpos($html, '</head>'));
        foreach (['name="facebook-domain-verification" content="fbcode123"', 'name="p:domain_verify" content="pin456"', 'name="yandex-verification" content="yan789"', 'name="tiktok-developers-site-verification" content="tik000"', 'name="google-site-verification" content="goo111"', 'name="outro-servico" content="zzz999"'] as $tag) {
            $this->assertStringContainsString($tag, $topo);
        }
        $this->get('/google9f8e7d6c5b4a.html')->assertOk()->assertSee('google-site-verification: google9f8e7d6c5b4a.html', false);
        $this->get('/bing.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->get('/naoexiste123.html')->assertNotFound();
    }

    public function test_arquivo_com_nome_perigoso_e_recusado_ao_salvar(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->put('/painel/configuracoes/seo', ['seo' => ['verify_files' => 'robots.txt => hack']])->assertSessionHasErrors('seo.verify_files');
        $this->put('/painel/configuracoes/seo', ['seo' => ['verify_meta' => '<script>x</script>']])->assertSessionHasErrors('seo.verify_meta');
    }
}
