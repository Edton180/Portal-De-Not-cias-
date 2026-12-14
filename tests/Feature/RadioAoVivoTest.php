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
use App\Support\Settings;
use Tests\TestCase;

class RadioAoVivoTest extends TestCase
{
    public function test_youtube_vira_embed_so_com_links_do_youtube(): void
    {
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', (string) LiveMedia::youtubeEmbed('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
        $this->assertStringContainsString('embed/dQw4w9WgXcQ', (string) LiveMedia::youtubeEmbed('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertStringContainsString('live_stream?channel=UCabcdefghijklmnopqrstuv', (string) LiveMedia::youtubeEmbed('https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv/live'));
        $this->assertNull(LiveMedia::youtubeEmbed('https://site-falso.com/watch?v=dQw4w9WgXcQ'));
        $this->assertNull(LiveMedia::youtubeEmbed('javascript:alert(1)'));
    }

    public function test_programa_ao_vivo_do_youtube_aparece_no_player_e_na_api(): void
    {
        Settings::set(['radio.enabled' => true, 'radio.live_on' => true, 'radio.live_kind' => 'youtube', 'radio.live_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'radio.live_title' => 'Jornal Exemplo ao vivo', 'radio.live_host' => 'Edton', 'radio.places' => ['topbar']]);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-live-yt="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);
        $json = $this->getJson('/radio/agora')->assertOk()->json();
        $this->assertSame('Jornal Exemplo ao vivo', $json['program']);
        $this->assertTrue($json['live']);
        $this->assertSame('Edton', $json['host']);

        Settings::set(['radio.live_on' => false, 'radio.stream' => 'https://stream.exemplo.com/live']);
        $this->assertStringNotContainsString('data-live-yt', $this->get('/')->getContent());
    }

    public function test_ao_vivo_por_link_de_audio_troca_o_stream(): void
    {
        Settings::set(['radio.enabled' => true, 'radio.stream' => 'https://stream.exemplo.com/normal', 'radio.live_on' => true, 'radio.live_kind' => 'stream', 'radio.live_url' => 'https://stream.exemplo.com/ao-vivo', 'radio.places' => ['topbar']]);
        $this->assertSame('https://stream.exemplo.com/ao-vivo', LiveMedia::radioStream());
        Settings::set(['radio.live_on' => false]);
        $this->assertSame('https://stream.exemplo.com/normal', LiveMedia::radioStream());
    }

    public function test_botao_no_ar_liga_e_desliga_e_recusa_ao_vivo_incompleto(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        Settings::set(['radio.live_kind' => 'youtube', 'radio.live_url' => 'https://site-falso.com/x']);
        $this->post('/painel/radio/ao-vivo')->assertSessionHas('error');
        $this->assertFalse((bool) setting('radio.live_on'));

        Settings::set(['radio.live_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
        $this->post('/painel/radio/ao-vivo')->assertSessionHas('success');
        $this->assertTrue((bool) setting('radio.live_on'));
        $this->post('/painel/radio/ao-vivo')->assertSessionHas('success');
        $this->assertFalse((bool) setting('radio.live_on'));
    }

    public function test_novos_estilos_do_player_existem(): void
    {
        foreach (['retro', 'vidro', 'gradiente'] as $skin) {
            $this->assertArrayHasKey($skin, LiveMedia::RADIO_SKINS);
            $this->assertStringContainsString('.skin-'.$skin, (string) file_get_contents(public_path('css/site.css')));
        }
    }
}
