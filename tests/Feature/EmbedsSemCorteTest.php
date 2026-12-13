<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */
namespace Tests\Feature;

use App\Support\Embed;
use Tests\TestCase;

class EmbedsSemCorteTest extends TestCase
{
    public function test_regra_16_9_vale_so_para_youtube_e_vimeo(): void
    {
        $css = file_get_contents(public_path('css/site.css'));
        $this->assertDoesNotMatchRegularExpression('/\.richtext iframe\{[^}]*aspect-ratio/', $css);
        $this->assertStringContainsString('.richtext iframe[src*="youtube"]', $css);
        $this->assertStringContainsString('.richtext blockquote.instagram-media', $css);
    }

    public function test_facebook_reel_post_e_video_tem_caixas_proprias(): void
    {
        $reel = Embed::render('https://www.facebook.com/reel/123456789');
        $this->assertStringContainsString('embed-vertical', $reel);
        $this->assertStringContainsString('plugins/video.php', $reel);
        $post = Embed::render('https://www.facebook.com/portalhs/posts/987654321');
        $this->assertStringContainsString('embed-fb-post', $post);
        $this->assertStringNotContainsString('class="embed-video"', $post);
        $video = Embed::render('https://www.facebook.com/portalhs/videos/555');
        $this->assertStringContainsString('class="embed-video"', $video);
    }
}
