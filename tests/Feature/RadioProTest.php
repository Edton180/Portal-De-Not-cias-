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
use App\Support\LiveMedia;
use App\Support\RadioNowPlaying;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RadioProTest extends TestCase
{
    private function radioOn(array $extra = []): void
    {
        Settings::set(array_merge(['radio.enabled' => true, 'radio.name' => 'Rádio Teste', 'radio.stream' => 'https://stream.exemplo.com/live'], $extra));
    }

    public function test_every_skin_renders_with_its_class_and_accent_color(): void
    {
        foreach (array_keys(LiveMedia::RADIO_SKINS) as $skin) {
            $this->radioOn(['radio.skin' => $skin, 'radio.color' => '#ff0066']);
            $html = $this->get('/radio')->assertOk()->getContent();
            $this->assertStringContainsString('skin-'.$skin, $html);
            $this->assertStringContainsString('--rc:#ff0066', $html);
        }
        // cor inválida ou estilo desconhecido nunca chegam ao HTML
        $this->radioOn(['radio.skin' => '<x>', 'radio.color' => 'red;}</style>']);
        $html = $this->get('/radio')->getContent();
        $this->assertStringContainsString('skin-moderno', $html);
        $this->assertStringNotContainsString('--rc:red', $html);
    }

    public function test_grade_built_in_the_panel_shows_now_next_and_week_tabs(): void
    {
        $now = now();
        $from = $now->copy()->subMinutes(30);
        $to = $now->copy()->addMinutes(30);
        if ($from->dayOfWeek !== $to->dayOfWeek || $to->lte($from)) {
            $this->markTestSkipped('perto da meia-noite');
        }
        $this->radioOn(['radio.grade' => [
            ['name' => 'Manhã Total', 'host' => 'Ana Lima', 'desc' => 'Notícias e música', 'from' => $from->format('H:i'), 'to' => $to->format('H:i'), 'days' => [0, 1, 2, 3, 4, 5, 6]],
            ['name' => 'Fim de Noite', 'host' => 'Beto', 'desc' => '', 'from' => $to->copy()->addMinutes(10)->format('H:i'), 'to' => $to->copy()->addMinutes(50)->format('H:i'), 'days' => [0, 1, 2, 3, 4, 5, 6]],
        ]]);
        $this->assertSame('Manhã Total', LiveMedia::radioNow());
        $this->assertSame('Fim de Noite', LiveMedia::radioNext()['name']);
        $this->get('/radio')->assertOk()->assertSee('Programação da semana')->assertSee('Manhã Total')->assertSee('com Ana Lima')->assertSee('Notícias e música')->assertSee('A seguir: Fim de Noite')->assertSee('data-grade-tab', false)->assertSee('no ar');
        $this->getJson('/radio/agora')->assertOk()->assertJsonPath('program', 'Manhã Total')->assertJsonPath('host', 'Ana Lima')->assertJsonPath('next.name', 'Fim de Noite');
    }

    public function test_panel_saves_the_grade_and_discards_incomplete_rows(): void
    {
        $admin = $this->user(Role::SuperAdmin);
        $this->actingAs($admin)->get('/painel/configuracoes/aovivo')->assertOk()->assertSee('Grade de programação')->assertSee('Estilo do player')->assertSee('data-grade-add', false);
        $this->actingAs($admin)->put('/painel/configuracoes/aovivo', [
            'radio' => ['enabled' => '1', 'stream' => 'https://s.exemplo.com/live', 'skin' => 'neon', 'color' => '#00ccff', 'slogan' => 'A rádio da cidade', 'request' => '1',
                'grade' => [
                    ['name' => 'Bom Dia', 'host' => 'Ana', 'from' => '06:00', 'to' => '09:00', 'days' => ['1', '2', '3']],
                    ['name' => '', 'from' => '10:00', 'to' => '11:00', 'days' => ['1']],
                    ['name' => 'Sem dia', 'from' => '10:00', 'to' => '11:00'],
                ]],
            'float' => ['side' => 'right'],
        ])->assertSessionHasNoErrors();
        $rows = LiveMedia::radioRows();
        $this->assertCount(1, $rows);
        $this->assertSame('Bom Dia', $rows[0]['name']);
        $this->assertSame([1, 2, 3], $rows[0]['days']);
        $this->assertSame('neon', LiveMedia::radioSkin());
        $this->assertSame('#00ccff', LiveMedia::radioColor());
        $this->actingAs($admin)->put('/painel/configuracoes/aovivo', ['radio' => ['skin' => 'inexistente'], 'float' => ['side' => 'right']])->assertSessionHasErrors('radio.skin');
        $this->actingAs($admin)->put('/painel/configuracoes/aovivo', ['radio' => ['color' => 'vermelho'], 'float' => ['side' => 'right']])->assertSessionHasErrors('radio.color');
    }

    public function test_old_text_schedule_still_works_together_with_the_grade(): void
    {
        $this->radioOn(['radio.schedule' => 'Todos 00:00-23:59 Programa Antigo']);
        $this->assertSame('Programa Antigo', LiveMedia::radioNow());
        $this->get('/radio')->assertOk()->assertSee('Programa Antigo');
    }

    public function test_request_button_needs_whatsapp_and_the_switch(): void
    {
        $this->radioOn(['radio.request' => true, 'site.whatsapp' => null]);
        $this->get('/radio')->assertOk()->assertDontSee('Peça sua música');
        $this->radioOn(['radio.request' => true, 'site.whatsapp' => '(94) 99999-0000', 'radio.request_text' => 'Quero ouvir']);
        $this->get('/radio')->assertOk()->assertSee('Peça sua música')->assertSee('wa.me/94999990000', false);
        $this->radioOn(['radio.request' => false]);
        $this->get('/radio')->assertDontSee('Peça sua música');
    }

    public function test_now_playing_understands_icecast_azuracast_and_shoutcast(): void
    {
        $ice = RadioNowPlaying::parse(['icestats' => ['source' => [['listenurl' => 'http://x/outra', 'title' => 'Errada'], ['listenurl' => 'http://x/live', 'title' => 'Banda - Canção Boa']]]], 'https://x/live');
        $this->assertSame(['title' => 'Canção Boa', 'artist' => 'Banda', 'art' => null], $ice);
        $azura = RadioNowPlaying::parse(['now_playing' => ['song' => ['artist' => 'Fulano', 'title' => 'Hit', 'art' => 'https://cdn.exemplo.com/a.jpg']]]);
        $this->assertSame('Hit', $azura['title']);
        $this->assertSame('https://cdn.exemplo.com/a.jpg', $azura['art']);
        $this->assertNull(RadioNowPlaying::parse(['now_playing' => ['song' => ['title' => 'X', 'art' => 'javascript:alert(1)']]])['art']);
        $this->assertSame('Música X', RadioNowPlaying::parse(['songtitle' => 'Música X'])['title']);
        $this->assertNull(RadioNowPlaying::parse(['icestats' => ['source' => ['title' => '']]]));
        // marcações no título nunca passam
        $this->assertSame('alert(1)', RadioNowPlaying::parse(['songtitle' => '<script>alert(1)</script>'])['title']);
    }

    public function test_now_playing_endpoint_uses_the_typed_link_and_blocks_internal_addresses(): void
    {
        $this->radioOn(['radio.nowplaying_url' => 'https://8.8.8.8/status-json.xsl']);
        Http::fake(['8.8.8.8/*' => Http::response(['icestats' => ['source' => ['title' => 'Grupo - Faixa Um']]])]);
        $this->getJson('/radio/agora')->assertOk()->assertJsonPath('song.title', 'Faixa Um')->assertJsonPath('song.artist', 'Grupo');

        Cache::flush();
        $this->radioOn(['radio.nowplaying_url' => 'http://127.0.0.1:8000/admin']);
        Http::fake();
        $this->getJson('/radio/agora')->assertOk()->assertJsonPath('song', null);
        Http::assertNothingSent();
        $this->assertFalse(RadioNowPlaying::isPublicHost('http://192.168.0.10/x'));
        $this->assertFalse(RadioNowPlaying::isPublicHost('http://localhost/x'));
        $this->assertTrue(RadioNowPlaying::isPublicHost('https://8.8.8.8/x'));
    }

    public function test_endpoint_does_not_exist_when_radio_is_off(): void
    {
        $this->getJson('/radio/agora')->assertNotFound();
    }
}
