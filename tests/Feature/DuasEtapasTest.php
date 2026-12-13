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
use App\Support\Totp;
use Tests\TestCase;

class DuasEtapasTest extends TestCase
{
    public function test_codigo_totp_confere_com_o_vetor_oficial_da_rfc_6238(): void
    {
        $this->assertSame('287082', Totp::codigo('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59));
        $this->assertSame('081804', Totp::codigo('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1111111109));
    }

    public function test_codigo_nao_pode_ser_usado_duas_vezes(): void
    {
        $s = Totp::novoSegredo();
        $c = Totp::codigo($s);
        $this->assertTrue(Totp::confere($s, $c, 1));
        $this->assertFalse(Totp::confere($s, $c, 1));
        $this->assertFalse(Totp::confere($s, '12', 1));
    }

    public function test_ligar_a_verificacao_no_perfil_e_entrar_so_com_o_codigo(): void
    {
        $user = $this->user(Role::SuperAdmin, ['email' => 'chefe@example.com']);
        $this->actingAs($user);
        $this->post('/painel/perfil/2fa/ativar')->assertRedirect();
        $user->refresh();
        $this->assertFalse($user->hasTwoFactor());
        // código errado não liga
        $this->post('/painel/perfil/2fa/confirmar', ['codigo' => '000000'])->assertSessionHasErrors('codigo');
        $this->post('/painel/perfil/2fa/confirmar', ['codigo' => Totp::codigo((string) $user->two_factor_secret)])->assertSessionHas('codigos_2fa');
        $user->refresh();
        $this->assertTrue($user->hasTwoFactor());
        $this->assertCount(8, (array) $user->two_factor_recovery_codes);
        $this->assertStringNotContainsString((string) $user->two_factor_secret, (string) $user->getRawOriginal('two_factor_secret'));

        auth()->logout();
        $this->flushSession();
        // senha certa sozinha não entra
        $this->post('/entrar', ['email' => 'chefe@example.com', 'password' => 'senha12345'])->assertRedirect('/entrar/verificacao');
        $this->assertGuest();
        $this->get('/painel')->assertRedirect();
        // código errado
        $this->post('/entrar/verificacao', ['codigo' => '111111'])->assertSessionHasErrors('codigo');
        $this->assertGuest();
        // código certo (outro passo de tempo, pois o anterior já foi usado)
        $segredo = (string) $user->two_factor_secret;
        $agora = time() + 30;
        $this->travelTo(now()->addSeconds(30));
        $this->post('/entrar/verificacao', ['codigo' => Totp::codigo($segredo, $agora)])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_codigo_de_recuperacao_vale_uma_vez(): void
    {
        $user = $this->user(Role::Admin, ['email' => 'rec@example.com']);
        $user->forceFill(['two_factor_secret' => Totp::novoSegredo(), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => ['aaaaaa-bbbbbb', 'cccccc-dddddd']])->save();
        $this->post('/entrar', ['email' => 'rec@example.com', 'password' => 'senha12345'])->assertRedirect('/entrar/verificacao');
        $this->post('/entrar/verificacao', ['codigo' => 'aaaaaa-bbbbbb'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['cccccc-dddddd'], array_values((array) $user->fresh()->two_factor_recovery_codes));
        auth()->logout();
        $this->flushSession();
        $this->post('/entrar', ['email' => 'rec@example.com', 'password' => 'senha12345']);
        $this->post('/entrar/verificacao', ['codigo' => 'aaaaaa-bbbbbb'])->assertSessionHasErrors('codigo');
        $this->assertGuest();
    }

    public function test_desafio_sem_senha_antes_volta_para_o_login_e_tentativas_sao_limitadas(): void
    {
        $this->get('/entrar/verificacao')->assertRedirect('/entrar');
        $user = $this->user(Role::Admin, ['email' => 'lim@example.com']);
        $user->forceFill(['two_factor_secret' => Totp::novoSegredo(), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => []])->save();
        $this->post('/entrar', ['email' => 'lim@example.com', 'password' => 'senha12345']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/entrar/verificacao', ['codigo' => '000000'])->assertSessionHasErrors('codigo');
        }
        $this->post('/entrar/verificacao', ['codigo' => Totp::codigo((string) $user->two_factor_secret)])->assertSessionHasErrors('codigo');
        $this->assertGuest();
    }

    public function test_desligar_pede_a_senha(): void
    {
        $user = $this->user(Role::Admin);
        $user->forceFill(['two_factor_secret' => Totp::novoSegredo(), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => ['x']])->save();
        $this->actingAs($user);
        $this->post('/painel/perfil/2fa/desativar', ['senha_2fa' => 'errada'])->assertSessionHasErrors('senha_2fa');
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->post('/painel/perfil/2fa/desativar', ['senha_2fa' => 'senha12345'])->assertRedirect();
        $this->assertFalse($user->fresh()->hasTwoFactor());
        $this->get('/painel/perfil')->assertOk()->assertSee('Verificação em duas etapas');
    }
}
