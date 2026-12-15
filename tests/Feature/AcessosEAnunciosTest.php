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
use App\Models\ActivityLog;
use App\Models\Ad;
use App\Support\Dispositivo;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AcessosEAnunciosTest extends TestCase
{
    public function test_tempo_atras_e_exato(): void
    {
        $this->assertSame('agora mesmo', tempo_atras(now()->subSeconds(20)));
        $this->assertSame('há 1 minuto', tempo_atras(now()->subSeconds(70)));
        $this->assertSame('há 3 horas', tempo_atras(now()->subHours(3)->subMinutes(10)));
        $this->assertSame('há 5 dias', tempo_atras(now()->subDays(5)->subHours(2)));
        $this->assertSame('há 2 meses', tempo_atras(now()->subDays(75)));
        $this->assertSame('nunca', tempo_atras(null));
    }

    public function test_situacao_de_acesso_da_pessoa(): void
    {
        $nunca = $this->user(Role::Editor);
        $this->assertSame('Nunca acessou', $nunca->situacaoAcesso()['rotulo']);

        $online = $this->user(Role::Editor, ['last_seen_at' => now()->subMinute(), 'last_login_at' => now()->subDays(9)]);
        $this->assertSame('Online agora', $online->situacaoAcesso()['rotulo']);

        $velho = $this->user(Role::Editor, ['last_login_at' => now()->subDays(45)]);
        $s = $velho->situacaoAcesso();
        $this->assertSame('há 45 dias', $s['rotulo']);
        $this->assertSame('red', $s['cor']);
    }

    public function test_painel_registra_ultimo_movimento_sem_mexer_na_ultima_entrada(): void
    {
        $u = $this->user(Role::Editor, ['last_login_at' => now()->subDays(3), 'last_seen_at' => null]);
        $antes = $u->last_login_at->timestamp;
        $this->actingAs($u)->get(route('admin.dashboard'))->assertOk();
        $u->refresh();
        $this->assertNotNull($u->last_seen_at);
        $this->assertLessThan(10, abs($u->last_seen_at->timestamp - now()->timestamp));
        $this->assertSame($antes, $u->last_login_at->timestamp);
    }

    public function test_entrada_guarda_aparelho_e_atualiza_acesso(): void
    {
        $this->assertSame('Chrome no Android', Dispositivo::resumo('Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36'));
        $this->assertSame('Edge no Windows', Dispositivo::resumo('Mozilla/5.0 (Windows NT 10.0; Win64) Chrome/120 Safari/537 Edg/120'));

        $u = $this->user(Role::Editor, ['email' => 'acesso@example.com', 'password' => bcrypt('Senha-Forte-123')]);
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 13) Chrome/120 Mobile Safari/537.36')
            ->post(route('login.attempt'), ['email' => 'acesso@example.com', 'password' => 'Senha-Forte-123']);
        $u->refresh();
        $this->assertNotNull($u->last_login_at);
        $this->assertNotNull($u->last_seen_at);
        $log = ActivityLog::where('user_id', $u->id)->where('action', 'login')->latest('id')->first();
        $this->assertStringContainsString('Chrome no Android', (string) $log?->description);
    }

    public function test_lista_e_ficha_do_usuario_mostram_acesso_e_historico(): void
    {
        $admin = $this->user(Role::SuperAdmin);
        $ed = $this->user(Role::Editor, ['name' => 'Fulana Editora', 'last_login_at' => now()->subDays(40)]);
        $this->actingAs($admin);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('há 40 dias')->assertSee('Sem acessar há 30 dias ou mais');
        $this->get(route('admin.users.edit', $ed))->assertOk()->assertSee('Histórico de entradas')->assertSee('Nenhuma entrada registrada ainda.');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Equipe: último acesso')->assertSee('Fulana Editora');
    }

    public function test_equipe_logada_nao_conta_impressao_nem_clique(): void
    {
        @mkdir(public_path('uploads/banners'), 0755, true);
        $ad = Ad::create(['name' => 'Banner', 'position' => 'sidebar_top', 'type' => 'image', 'image_path' => 'banners/x.gif', 'link_url' => 'https://example.com', 'width' => 300, 'height' => 250]);
        $this->actingAs($this->user(Role::SuperAdmin))->get(route('ads.click', $ad));
        $this->assertSame(0, (int) $ad->fresh()->clicks);
        auth()->logout();
        $this->flushSession();
        $this->get(route('ads.click', $ad));
        $this->assertSame(1, (int) $ad->fresh()->clicks);
    }

    public function test_id_do_adsense_aceita_formatos_comuns_e_ads_txt_sempre_tem_a_linha_do_google(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->put(route('admin.settings.update', 'anuncios'), [
            'ads' => ['adsense_client' => ' pub-1234567890123456 ', 'txt' => "example.com, 999, DIRECT\n", 'inside_paragraph' => 3, 'inside_repeat' => 0, 'popup_hours' => 24],
        ])->assertSessionHasNoErrors();
        $this->assertSame('ca-pub-1234567890123456', setting('ads.adsense_client'));
        auth()->logout();
        $txt = $this->get('/ads.txt')->assertOk()->getContent();
        $this->assertStringContainsString('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0', $txt);
        $this->assertStringContainsString('example.com, 999, DIRECT', $txt);
    }

    public function test_adsense_e_banner_proprio_convivem_na_mesma_posicao(): void
    {
        $this->makePost(); // página sem matéria não leva anúncio (política do Google)
        Settings::set(['ads.adsense_client' => 'ca-pub-1234567890123456']);
        Ad::create(['name' => 'Banner', 'position' => 'sidebar_top', 'type' => 'image', 'image_path' => 'banners/x.gif', 'link_url' => 'https://example.com', 'width' => 300, 'height' => 250, 'weight' => 1]);
        Ad::create(['name' => 'AdSense', 'position' => 'sidebar_top', 'type' => 'adsense', 'adsense_slot' => '9876543210', 'adsense_format' => 'auto', 'weight' => 1]);
        $achou = ['image' => false, 'adsense' => false];
        for ($i = 0; $i < 40 && in_array(false, $achou, true); $i++) {
            $html = $this->get('/ultimas-noticias')->getContent();
            $achou['image'] = $achou['image'] || str_contains($html, 'ad--image');
            $achou['adsense'] = $achou['adsense'] || str_contains($html, 'data-ad-slot="9876543210"');
        }
        $this->assertSame(['image' => true, 'adsense' => true], $achou);
    }
}
