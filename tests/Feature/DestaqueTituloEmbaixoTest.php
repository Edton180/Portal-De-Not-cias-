<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class DestaqueTituloEmbaixoTest extends TestCase
{
    public function test_cartoes_pequenos_do_destaque_tem_titulo_embaixo_da_foto_no_celular(): void
    {
        $css = (string) file_get_contents(public_path('css/site.css'));
        $this->assertStringContainsString('.hl-mosaic>.card-overlay.has-img:not(:first-child) .card-img{height:auto;aspect-ratio:16/10', $css);
        $this->assertStringContainsString('.card-img::after{display:none}', $css);
    }
}
