<?php

namespace Tests\Feature;

use Tests\TestCase;

class InstalacaoPrimeiroAcessoTest extends TestCase
{
    public function test_before_installing_the_visitor_is_sent_to_a_relative_install_address(): void
    {
        config(['portal.testing_not_installed' => true, 'app.url' => 'http://localhost']);

        $r = $this->get('/noticias');

        $r->assertStatus(302);
        // nunca o APP_URL de exemplo do .env: no servidor ele não existe para o visitante
        $this->assertSame('/install', $r->headers->get('Location'));
    }
}
