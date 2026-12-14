<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Tests\Unit;

use App\Support\Embed;
use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_removes_dangerous_markup(): void
    {
        $out = HtmlSanitizer::clean('<p onmouseover="x()">Oi <a href="javascript:alert(1)">link</a></p><iframe src="https://x"></iframe><style>p{}</style><img src="x" onerror="y()">');
        $this->assertStringNotContainsString('onmouseover', $out);
        $this->assertStringNotContainsString('javascript:', $out);
        $this->assertStringNotContainsString('<iframe', $out);
        $this->assertStringNotContainsString('<style', $out);
        $this->assertStringNotContainsString('onerror', $out);
    }

    public function test_keeps_editorial_markup(): void
    {
        $html = '<h2>Intertítulo</h2><p><strong>a</strong> <em>b</em> <a href="https://g1.globo.com" target="_blank">c</a></p><ul><li>x</li></ul><blockquote>q</blockquote>';
        $out = HtmlSanitizer::clean($html);
        $this->assertStringContainsString('<h2>Intertítulo</h2>', $out);
        $this->assertStringContainsString('rel="noopener"', $out);
        $this->assertStringContainsString('<blockquote>q</blockquote>', $out);
    }

    public function test_div_becomes_paragraph(): void
    {
        $this->assertSame('<p>texto</p>', HtmlSanitizer::clean('<div>texto</div>'));
    }

    public function test_embed_providers(): void
    {
        $this->assertSame('youtube', Embed::provider('https://youtu.be/aqz-KE-bpKQ'));
        $this->assertSame('tiktok', Embed::provider('https://www.tiktok.com/@meuportal/video/7300000000000000000'));
        $this->assertSame('instagram', Embed::provider('https://www.instagram.com/p/abc/'));
        $this->assertNull(Embed::provider('javascript:alert(1)'));
        $this->assertNull(Embed::provider('https://example.com/video'));
        $this->assertStringContainsString('data-video-id="7300000000000000000"', Embed::render('https://www.tiktok.com/@meuportal/video/7300000000000000000'));
    }
}
