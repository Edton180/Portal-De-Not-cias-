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
use Tests\TestCase;

class SegurancaReforcadaTest extends TestCase
{
    public function test_security_headers_are_sent_and_hsts_only_over_https(): void
    {
        $http = $this->get('/entrar');
        $http->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $this->assertStringContainsString("object-src 'none'", (string) $http->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', (string) $http->headers->get('Cache-Control'));
        $this->assertNull($http->headers->get('Strict-Transport-Security'));

        // atrás de Cloudflare/Nginx: o proxy avisa que o visitante veio por https
        $https = $this->get('/entrar', ['X-Forwarded-Proto' => 'https']);
        $this->assertStringContainsString('max-age=31536000', (string) $https->headers->get('Strict-Transport-Security'));
    }

    public function test_a_forged_forwarded_for_cannot_change_the_visitor_ip(): void
    {
        $this->user(Role::SuperAdmin);
        $res = $this->get('/entrar', ['X-Forwarded-For' => '1.2.3.4']);
        $res->assertOk();
        $this->assertNotSame('1.2.3.4', request()->ip());
    }

    public function test_the_public_htaccess_blocks_hidden_files_and_leftovers(): void
    {
        $ht = (string) file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('sql|bak', $ht);
        $this->assertStringContainsString('well-known', $ht);
        $up = (string) file_get_contents(public_path('uploads/.htaccess'));
        $this->assertStringContainsString('php', $up);
    }

    public function test_the_panel_is_closed_to_guests_and_to_low_roles(): void
    {
        $this->get('/painel')->assertRedirect();
        $this->actingAs($this->user(Role::Editor))->get('/painel/atualizacoes')->assertForbidden();
    }
}
