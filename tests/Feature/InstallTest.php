<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Tests\Feature;

use Tests\TestCase;

class InstallTest extends TestCase
{
    public function test_site_redirects_to_installer_when_not_installed(): void
    {
        config(['portal.testing_not_installed' => true]);
        $this->get('/')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertSee('Instalar o portal');
    }

    public function test_installer_is_closed_after_install(): void
    {
        $this->get('/install')->assertRedirect('/');
    }

    public function test_security_headers(): void
    {
        $this->get('/entrar')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString("script-src 'self'", $this->get('/entrar')->headers->get('Content-Security-Policy'));
    }
}
