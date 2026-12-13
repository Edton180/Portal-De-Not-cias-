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

class Versao1917Test extends TestCase
{
    public function test_guia_onde_fica_cada_ajuste_leva_a_ajustes_que_existem(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $html = $this->get('/painel/configuracoes/marca')->assertOk()->getContent();
        $this->assertStringContainsString('Onde fica cada ajuste?', $html);
        preg_match_all('#configuracoes/(\w+)\#(aj-[\w-]+)#', $html, $m, PREG_SET_ORDER);
        $this->assertGreaterThanOrEqual(10, count($m));
        $paginas = [];
        foreach ($m as [, $aba, $ancora]) {
            $paginas[$aba] ??= $this->get('/painel/configuracoes/'.$aba)->assertOk()->getContent();
            $this->assertStringContainsString('id="'.$ancora.'"', $paginas[$aba], "Ajuste {$ancora} não existe na aba {$aba}");
        }
    }

    public function test_texto_fixo_do_fim_com_cores_fica_na_aba_conteudo_e_a_pagina_nao_quebra(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $html = $this->get('/painel/configuracoes/conteudo')->assertOk()->getContent();
        foreach (['site[fim_ativo]', 'site[fim_texto]', 'site[fim_fundo]', 'site[fim_cor]', 'typo[sub_size]', 'typo[post_size]'] as $campo) {
            $this->assertStringContainsString('name="'.$campo.'"', $html);
        }
        $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'), 'divs desbalanceadas na aba Conteúdo');
    }

    public function test_posicao_do_logo_e_individual_por_aparelho(): void
    {
        Settings::set(['site.alinha_pc' => 'centro', 'site.alinha_tab' => 'esquerda', 'site.alinha_cel' => 'esquerda']);
        $body = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<body class="[^"]*logo-centro-pc/', $body);
        $this->assertDoesNotMatchRegularExpression('/<body class="[^"]*logo-centro-(tab|cel)/', $body);
        $css = file_get_contents(public_path('css/site.css'));
        $this->assertStringContainsString('@media (min-width:1101px){body.logo-centro-pc', $css);
    }

    public function test_ajustes_do_logo_mostram_a_faixa_de_cada_aparelho(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $html = $this->get('/painel/configuracoes/marca')->assertOk()->getContent();
        $this->assertStringContainsString('telas de 1101 px ou mais', $html);
        $this->assertStringContainsString('data-aparelho-agora', $html);
    }
}
