<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class DestaqueTituloEmbaixoTest extends TestCase
{
    public function test_cartoes_pequenos_do_destaque_tem_titulo_menor_sobre_a_foto_no_celular(): void
    {
        $css = (string) file_get_contents(public_path('css/site.css'));
        $this->assertStringContainsString('.hl-mosaic>.card-overlay:not(:first-child) .card-title{font-size:clamp(11px,2.9vw,13px)', $css);
        $this->assertStringNotContainsString('aspect-ratio:16/10;flex:none', $css);
    }
}
