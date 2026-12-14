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
use App\Services\FotosDuplicadas;
use App\Services\LimpezaFotos;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FotosDuplicadasTest extends TestCase
{
    private string $dir;

    private string $rel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rel = 'teste-dup-'.uniqid();
        $this->dir = public_path('uploads/'.$this->rel);
        File::makeDirectory($this->dir, 0755, true);
        File::deleteDirectory(LimpezaFotos::raiz());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        File::deleteDirectory(LimpezaFotos::raiz());
        parent::tearDown();
    }

    /** Cria uma imagem com um desenho próprio (cada $semente é uma foto diferente). */
    private function foto(string $nome, int $semente, int $w = 400, int $h = 300): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        mt_srand($semente);
        for ($i = 0; $i < 12; $i++) {
            imagefilledrectangle($im, mt_rand(0, intdiv($w, 2)), mt_rand(0, intdiv($h, 2)), mt_rand(intdiv($w, 2), $w), mt_rand(intdiv($h, 2), $h), imagecolorallocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
        }
        str_ends_with($nome, '.png') ? imagepng($im, $this->dir.'/'.$nome) : imagewebp($im, $this->dir.'/'.$nome, 90);

        return '/uploads/'.$this->rel.'/'.$nome;
    }

    private function fig(string $src): string
    {
        return '<figure data-credito="Reprodução"><img src="'.$src.'" alt="t"></figure>';
    }

    public function test_capa_repetida_no_comeco_do_texto_perde_so_a_segunda_copia(): void
    {
        $capa = $this->foto('capa-abc123-large.webp', 1);
        $outra = $this->foto('capa-zzz999-large.webp', 1); // mesma imagem, outro sufixo aleatório
        $r = app(FotosDuplicadas::class)->limpar($this->fig($outra).'<p>Texto da matéria.</p>', $capa);

        $this->assertCount(1, $r['removidas']);
        $this->assertSame('<p>Texto da matéria.</p>', $r['html']);
    }

    public function test_galeria_em_pares_fica_com_uma_copia_de_cada_foto(): void
    {
        $html = '';
        foreach ([1, 2, 3] as $n) {
            $html .= $this->fig($this->foto("galeria-{$n}-aaaaaa-large.webp", $n)).$this->fig($this->foto("galeria-{$n}-bbbbbb-large.webp", $n))."\n";
        }
        $r = app(FotosDuplicadas::class)->limpar('<p>Abre.</p>'.$html.'<p>Fecha.</p>');

        $this->assertCount(3, $r['removidas']);
        $this->assertSame(3, substr_count($r['html'], '<figure'));
        $this->assertStringContainsString('galeria-1-aaaaaa', $r['html']);
        $this->assertStringNotContainsString('galeria-1-bbbbbb', $r['html']);
        $this->assertStringContainsString('<p>Fecha.</p>', $r['html']);
    }

    public function test_galeria_legitima_sem_repeticao_nao_muda(): void
    {
        $html = $this->fig($this->foto('a-aaaaaa-large.webp', 1)).$this->fig($this->foto('b-bbbbbb-large.webp', 2)).$this->fig($this->foto('c-cccccc-large.webp', 3));
        $r = app(FotosDuplicadas::class)->limpar($html);

        $this->assertSame([], $r['removidas']);
        $this->assertSame($html, $r['html']);
    }

    public function test_mesmo_nome_mas_foto_diferente_nao_e_removida(): void
    {
        $html = $this->fig($this->foto('igual-aaaaaa-large.webp', 1)).$this->fig($this->foto('igual-bbbbbb-large.webp', 99));
        $r = app(FotosDuplicadas::class)->limpar($html);

        $this->assertSame([], $r['removidas']);
        $this->assertCount(1, $r['diferentes']);
        $this->assertSame($html, $r['html']);
    }

    public function test_so_webp_sem_par_e_arquivo_ausente_ficam_intactos(): void
    {
        $so = $this->fig($this->foto('so-aaaaaa-large.webp', 5)).'<p>x</p>';
        $this->assertSame($so, app(FotosDuplicadas::class)->limpar($so)['html']);

        $sumida = $this->fig('/uploads/'.$this->rel.'/nada-aaaaaa-large.webp').$this->fig('/uploads/'.$this->rel.'/nada-bbbbbb-large.webp');
        $r = app(FotosDuplicadas::class)->limpar($sumida);
        $this->assertSame([], $r['removidas']);
        $this->assertCount(1, $r['nao_confirmadas']);
        $this->assertSame($sumida, $r['html']);
    }

    public function test_foto_igual_separada_por_texto_so_e_listada_como_suspeita(): void
    {
        $html = $this->fig($this->foto('rep-aaaaaa-large.webp', 4)).'<p>Texto no meio.</p>'.$this->fig($this->foto('rep-bbbbbb-large.webp', 4));
        $r = app(FotosDuplicadas::class)->limpar($html);

        $this->assertSame([], $r['removidas']);
        $this->assertCount(1, $r['suspeitas']);
        $this->assertSame($html, $r['html']);
    }

    public function test_simulacao_nao_muda_nada_aplicar_limpa_e_rodar_duas_vezes_nao_remove_mais(): void
    {
        $dup = $this->fig($this->foto('p-aaaaaa-large.webp', 7)).$this->fig($this->foto('p-bbbbbb-large.webp', 7)).'<p>fim</p>';
        $post = $this->makePost(['body' => $dup]);
        $limpeza = app(LimpezaFotos::class);

        $sim = $limpeza->nova('simulacao');
        $rel = $limpeza->passo($sim, 5);
        $this->assertTrue($rel['fim']);
        $this->assertSame(1, $rel['fotos_removidas']);
        $this->assertSame($dup, $post->fresh()->body);

        $ap = $limpeza->nova('aplicar');
        $rel = $limpeza->passo($ap, 5);
        $this->assertSame(1, $rel['fotos_removidas']);
        $this->assertSame(1, substr_count($post->fresh()->body, '<figure'));
        $this->assertFileExists($this->dir.'/p-bbbbbb-large.webp'); // nenhum arquivo é apagado

        $de_novo = $limpeza->passo($limpeza->nova('aplicar'), 5);
        $this->assertSame(0, $de_novo['fotos_removidas']);
        $this->assertSame(1, substr_count($post->fresh()->body, '<figure'));
    }

    public function test_aplicar_exige_simulacao_antes(): void
    {
        $this->expectException(\RuntimeException::class);
        app(LimpezaFotos::class)->nova('aplicar');
    }

    public function test_desfazer_devolve_o_texto_so_de_quem_nao_foi_editado_depois(): void
    {
        $dup = fn (int $n) => $this->fig($this->foto("d{$n}-aaaaaa-large.webp", $n)).$this->fig($this->foto("d{$n}-bbbbbb-large.webp", $n));
        $a = $this->makePost(['body' => $dup(1)]);
        $b = $this->makePost(['body' => $dup(2)]);
        $limpeza = app(LimpezaFotos::class);
        $limpeza->passo($limpeza->nova('simulacao'), 500);
        $ap = $limpeza->nova('aplicar');
        $limpeza->passo($ap, 500);
        $b->forceFill(['body' => '<p>editada depois</p>'])->saveQuietly();

        $r = $limpeza->desfazer($ap);
        $this->assertSame(1, $r['restauradas']);
        $this->assertSame(2, substr_count($a->fresh()->body, '<figure'));
        $this->assertSame('<p>editada depois</p>', $b->fresh()->body);
    }

    public function test_comando_simula_por_padrao_e_pede_confirmacao_de_backup(): void
    {
        $this->makePost(['body' => $this->fig($this->foto('c-aaaaaa-large.webp', 3)).$this->fig($this->foto('c-bbbbbb-large.webp', 3))]);
        $this->artisan('portal:limpar-fotos-duplicadas')->assertSuccessful();
        $this->artisan('portal:limpar-fotos-duplicadas', ['--aplicar' => true])->assertFailed();
        $this->artisan('portal:limpar-fotos-duplicadas', ['--aplicar' => true, '--confirmo-backup' => true])->assertSuccessful();
    }

    public function test_painel_so_para_quem_gerencia_o_sistema(): void
    {
        $this->actingAs($this->user(Role::Editor));
        $this->get('/painel/fotos-duplicadas')->assertForbidden();
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->get('/painel/fotos-duplicadas')->assertOk()->assertSee('Rodar a simulação');
        $this->postJson('/painel/fotos-duplicadas/iniciar', ['modo' => 'aplicar'])->assertStatus(422);
        $rodada = $this->postJson('/painel/fotos-duplicadas/iniciar', ['modo' => 'simulacao'])->assertOk()->json('rodada');
        $this->postJson("/painel/fotos-duplicadas/{$rodada}/passo")->assertOk()->assertJsonPath('fim', true);
        $this->postJson('/painel/fotos-duplicadas/..%2Fx/passo')->assertNotFound();
    }

    public function test_importador_traz_uma_foto_por_nome_base(): void
    {
        $pasta = sys_get_temp_dir().'/hs-dup-'.uniqid();
        File::makeDirectory($pasta.'/editor/midia', 0755, true);
        foreach (['10_midia_pcipal_img_1.webp', '10_midia_pcipal_img_1.jpeg', '10_midia_2_img_1.webp', '10_midia_2_img_1.png'] as $f) {
            $im = imagecreatetruecolor(300, 200);
            match (pathinfo($f, PATHINFO_EXTENSION)) { 'webp' => imagewebp($im, "$pasta/editor/midia/$f"), 'png' => imagepng($im, "$pasta/editor/midia/$f"), default => imagejpeg($im, "$pasta/editor/midia/$f") };
        }
        $this->user(Role::SuperAdmin);
        $this->artisan('portal:importar-sistema-antigo', ['sql' => base_path('tests/fixtures/legado-sistema-antigo.sql'), '--pasta' => $pasta])->assertSuccessful();
        File::deleteDirectory($pasta);

        $post = \App\Models\Post::where('legacy_ref', 'antigo:10')->firstOrFail();
        $this->assertNotNull($post->cover_path);
        $this->assertSame(1, substr_count((string) $post->body, 'midia-2-img-1'), 'a foto da galeria entra uma vez só');
        $this->assertSame(0, substr_count((string) $post->body, 'midia-pcipal-img-1'), 'a capa não se repete no texto');
    }
}
