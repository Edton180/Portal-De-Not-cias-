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
use App\Models\HomeSection;
use App\Services\UpdateService;
use App\Support\LiveMedia;
use App\Support\Settings;
use App\Support\Theme;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RadioTvExtrasTest extends TestCase
{
    private function radioOn(array $extra = []): void
    {
        Settings::set(array_merge(['radio.enabled' => true, 'radio.name' => 'Rádio Teste', 'radio.stream' => 'https://stream.exemplo.com/live', 'radio.places' => ['topbar', 'float', 'header', 'footer', 'sidebar']], $extra));
    }

    public function test_nothing_new_appears_until_configured(): void
    {
        $this->seed(DemoSeeder::class);
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['data-radio', 'floaters', 'header-live', 'topbar-weather', 'tv-frame', 'footer-live'] as $marca) {
            $this->assertStringNotContainsString($marca, $html, $marca);
        }
        $this->get('/radio')->assertNotFound();
        $this->get('/radio/janela')->assertNotFound();
        $this->get('/tv-ao-vivo')->assertNotFound();
    }

    public function test_radio_needs_a_safe_stream_link_to_turn_on(): void
    {
        Settings::set(['radio.enabled' => true, 'radio.stream' => 'javascript:alert(1)']);
        $this->assertFalse(LiveMedia::radioOn());
        Settings::set(['radio.stream' => null]);
        $this->assertFalse(LiveMedia::radioOn());
        $this->radioOn();
        $this->assertTrue(LiveMedia::radioOn());
    }

    public function test_radio_appears_in_every_chosen_place_and_has_its_pages(): void
    {
        $this->seed(DemoSeeder::class);
        $this->radioOn(['radio.program' => 'Comando da Madrugada']);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('radio-bar', $html);
        $this->assertStringContainsString('radio-float', $html);
        $this->assertStringContainsString('radio-mini', $html);
        $this->assertStringContainsString('header-radio', $html);
        $this->assertStringContainsString('Comando da Madrugada', $html);
        $this->assertStringContainsString('data-stream="https://stream.exemplo.com/live"', $html);
        $this->get('/radio')->assertOk()->assertSee('Rádio Teste');
        $this->get('/radio/janela')->assertOk()->assertSee('continua tocando');
    }

    public function test_radio_only_shows_in_chosen_places(): void
    {
        $this->seed(DemoSeeder::class);
        $this->radioOn(['radio.places' => ['float']]);
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('radio-float', $html);
        $this->assertStringNotContainsString('radio-bar', $html);
        $this->assertStringNotContainsString('header-radio', $html);
    }

    public function test_schedule_picks_the_program_on_air(): void
    {
        $rows = LiveMedia::parseSchedule("Seg-Sex 06:00-09:00 Comando da Madrugada\nSab,Dom 10:00-12:00 Domingo Total\nTodos 22:00-02:00 Noite Adentro\nlinha inválida");
        $this->assertCount(3, $rows);
        $this->assertSame([1, 2, 3, 4, 5], $rows[0]['days']);
        $this->assertSame([6, 0], $rows[1]['days']);

        Settings::set(['radio.schedule' => "Seg-Sex 06:00-09:00 Comando da Madrugada\nTodos 22:00-02:00 Noite Adentro", 'radio.program' => 'Programação normal']);
        $this->travelTo(now()->next('Wednesday')->setTime(7, 30));
        $this->assertSame('Comando da Madrugada', LiveMedia::radioNow());
        $this->travelTo(now()->setTime(23, 10));
        $this->assertSame('Noite Adentro', LiveMedia::radioNow());
        $this->travelTo(now()->addDay()->setTime(1, 0));
        $this->assertSame('Noite Adentro', LiveMedia::radioNow(), 'programa que passa da meia-noite');
        $this->travelTo(now()->setTime(15, 0));
        $this->assertSame('Programação normal', LiveMedia::radioNow());
    }

    public function test_radio_page_lists_the_schedule_and_marks_the_current_one(): void
    {
        $this->radioOn(['radio.schedule' => 'Todos 00:00-23:59 Programa Sempre']);
        $this->get('/radio')->assertOk()->assertSee('Programação')->assertSee('Programa Sempre')->assertSee('no ar');
    }

    public function test_tv_sources_are_understood_and_unsafe_ones_refused(): void
    {
        Settings::set(['tv.source' => 'https://www.youtube.com/watch?v=abcDEF12345']);
        $this->assertSame(['type' => 'iframe', 'src' => 'https://www.youtube-nocookie.com/embed/abcDEF12345?rel=0'], LiveMedia::tv());
        Settings::set(['tv.source' => 'https://youtu.be/abcDEF12345']);
        $this->assertStringContainsString('/embed/abcDEF12345', LiveMedia::tv()['src']);
        Settings::set(['tv.source' => 'https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv']);
        $this->assertStringContainsString('live_stream?channel=UCabcdefghijklmnopqrstuv', LiveMedia::tv()['src']);
        Settings::set(['tv.source' => 'https://servidor.com/ao-vivo/index.m3u8']);
        $this->assertSame('hls', LiveMedia::tv()['type']);
        Settings::set(['tv.source' => '<iframe width="560" src="https://player.livepush.io/embed/xyz" onload="alert(1)"></iframe>']);
        $this->assertSame(['type' => 'iframe', 'src' => 'https://player.livepush.io/embed/xyz'], LiveMedia::tv());
        Settings::set(['tv.source' => '<iframe src="javascript:alert(1)"></iframe>']);
        $this->assertNull(LiveMedia::tv());
        Settings::set(['tv.source' => 'data:text/html,<script>alert(1)</script>']);
        $this->assertNull(LiveMedia::tv());
    }

    public function test_tv_page_and_places(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['tv.enabled' => true, 'tv.name' => 'TV Teste', 'tv.source' => 'https://servidor.com/live.m3u8', 'tv.places' => ['header', 'float', 'footer']]);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('header-tv', $html);
        $this->assertStringContainsString('float-tv', $html);
        $this->assertStringContainsString('footer-live', $html);
        $this->get('/tv-ao-vivo')->assertOk()->assertSee('TV Teste')->assertSee('data-hls="https://servidor.com/live.m3u8"', false);
    }

    public function test_weather_is_only_a_link_the_owner_typed(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['weather.enabled' => true, 'weather.city' => 'Tucuruí', 'weather.url' => null]);
        $this->assertStringNotContainsString('topbar-weather', $this->get('/')->getContent());
        Settings::set(['weather.url' => 'https://forecast7.com/pt/n3d77n49d67/tucurui/']);
        $this->get('/')->assertOk()->assertSee('topbar-weather', false)->assertSee('https://forecast7.com/pt/n3d77n49d67/tucurui/', false)->assertSee('Tucuruí');
    }

    public function test_floating_whatsapp_needs_number_and_switch(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['float.whatsapp' => true, 'site.whatsapp' => null]);
        $this->assertStringNotContainsString('float-wa', $this->get('/')->getContent());
        Settings::set(['site.whatsapp' => '(94) 99999-0000', 'float.side' => 'left']);
        $this->get('/')->assertOk()->assertSee('float-wa', false)->assertSee('https://wa.me/5594999990000', false)->assertSee('floaters-left', false);
        Settings::set(['float.whatsapp' => false]);
        $this->assertStringNotContainsString('float-wa', $this->get('/')->getContent());
    }

    public function test_shortcodes_in_pages_and_posts(): void
    {
        $this->seed(DemoSeeder::class);
        $post = $this->makePost(['body' => '<p>Antes</p><p>[radio]</p><p>[tv]</p><p>Depois</p>']);
        $off = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringNotContainsString('[radio]', $off);
        $this->assertStringNotContainsString('data-radio', $off);
        $this->radioOn(['radio.places' => []]);
        Settings::set(['tv.enabled' => true, 'tv.source' => 'https://servidor.com/live.m3u8']);
        $on = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('data-radio', $on);
        $this->assertStringContainsString('data-hls', $on);
        $this->assertStringNotContainsString('[tv]', $on);
    }

    public function test_home_sections_of_new_types_hide_when_unconfigured_and_show_when_configured(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.whatsapp' => null]);
        HomeSection::query()->delete();
        foreach (['radio', 'tv', 'weather', 'social', 'whatsapp', 'podcast', 'notifications'] as $i => $type) {
            HomeSection::create(['type' => $type, 'title' => null, 'options' => [], 'position' => $i + 1, 'is_active' => true]);
        }
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['sec-radio', 'sec-tv', 'sec-weather', 'sec-social', 'sec-whatsapp', 'sec-podcast', 'sec-notify'] as $c) {
            $this->assertStringNotContainsString($c, $html, $c);
        }
        $this->radioOn(['radio.places' => []]);
        Settings::set([
            'tv.enabled' => true, 'tv.source' => 'https://www.youtube.com/watch?v=abcDEF12345',
            'weather.enabled' => true, 'weather.url' => 'https://forecast7.com/pt/x/y/',
            'social.facebook' => 'https://facebook.com/x', 'social.counts' => ['facebook' => '44k'],
            'site.whatsapp' => '94999990000',
            'podcast.enabled' => true, 'podcast.spotify' => 'https://open.spotify.com/show/abc',
            'float.notifications_url' => 'https://whatsapp.com/channel/abc',
        ]);
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['sec-radio', 'sec-tv', 'sec-weather', 'sec-social', 'sec-whatsapp', 'sec-podcast', 'sec-notify'] as $c) {
            $this->assertStringContainsString($c, $html, $c);
        }
        $this->assertStringContainsString('44k', $html);
    }

    public function test_panel_saves_and_refuses_enabling_without_link(): void
    {
        $admin = $this->user(Role::SuperAdmin);
        $this->actingAs($admin)->get('/painel/configuracoes/aovivo')->assertOk()->assertSee('Rádio online')->assertSee('TV ao vivo')->assertSee('forecast7');
        $this->actingAs($admin)->put('/painel/configuracoes/aovivo', ['radio' => ['enabled' => '1', 'stream' => ''], 'float' => ['side' => 'right'], 'weather' => ['enabled' => '1', 'url' => '']])->assertSessionHasNoErrors();
        $this->assertFalse(LiveMedia::radioOn());
        $this->assertFalse(LiveMedia::weatherOn());
        $this->actingAs($admin)->put('/painel/configuracoes/aovivo', [
            'radio' => ['enabled' => '1', 'name' => 'Minha Rádio', 'stream' => 'https://s.exemplo.com/live', 'places' => ['float', 'topbar'], 'schedule' => 'Seg-Sex 06:00-09:00 Manhã'],
            'tv' => ['enabled' => '1', 'source' => 'https://www.youtube.com/watch?v=abcDEF12345', 'places' => ['header']],
            'weather' => ['enabled' => '1', 'city' => 'Tucuruí', 'url' => 'https://forecast7.com/pt/n3d77n49d67/tucurui/'],
            'float' => ['side' => 'left', 'whatsapp' => '1'],
        ])->assertSessionHasNoErrors();
        $this->assertTrue(LiveMedia::radioOn());
        $this->assertTrue(LiveMedia::tvOn());
        $this->assertTrue(LiveMedia::weatherOn());
        $this->assertTrue(LiveMedia::radioAt('float'));
        $this->assertFalse(LiveMedia::radioAt('footer'));
        $this->actingAs($admin)->put('/painel/configuracoes/aovivo', ['radio' => ['stream' => 'texto qualquer'], 'float' => ['side' => 'right']])->assertSessionHasErrors('radio.stream');
        $this->actingAs($admin)->put('/painel/configuracoes/aovivo', ['radio' => ['stream' => 'https://s.exemplo.com/live', 'places' => ['inexistente']], 'float' => ['side' => 'right']])->assertSessionHasErrors();
    }

    public function test_buttons_tab_hides_fixed_parts(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = $this->user(Role::SuperAdmin);
        $this->actingAs($admin)->get('/painel/configuracoes/botoes')->assertOk()->assertSee('Mostrar a lupa');
        $this->get('/')->assertSee('search-toggle', false)->assertSee('topbar-date', false)->assertSee('footer-login', false);
        $this->actingAs($admin)->put('/painel/configuracoes/botoes', [])->assertSessionHasNoErrors();
        auth()->logout();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('search-toggle', $html);
        $this->assertStringNotContainsString('topbar-date', $html);
        $this->assertStringNotContainsString('footer-login', $html);
    }

    public function test_social_counts_are_saved_with_the_networks_tab(): void
    {
        $admin = $this->user(Role::SuperAdmin);
        $this->actingAs($admin)->put('/painel/configuracoes/redes', ['social' => ['facebook' => 'https://facebook.com/x'], 'counts' => ['facebook' => '44k', 'instagram' => '']])->assertSessionHasNoErrors();
        $this->assertSame(['facebook' => '44k'], setting('social.counts'));
    }

    public function test_new_theme_exists_and_applies(): void
    {
        $this->assertArrayHasKey('canopy', config('themes.themes'));
        $base = array_keys(config('themes.themes.aurora.colors'));
        $this->assertSame($base, array_keys(config('themes.themes.canopy.colors')));
        $this->seed(DemoSeeder::class);
        Settings::set(['theme.active' => 'canopy']);
        Theme::reset();
        $this->get('/')->assertOk()->assertSee('theme-canopy', false);
    }

    public function test_updater_download_failure_gives_a_clear_message_and_package_is_light(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation too slow'));
        try {
            app(UpdateService::class)->downloadBranch('main', '9.9.9');
            $this->fail('devia falhar');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('conexão com o GitHub', $e->getMessage());
            $this->assertStringContainsString('too slow', $e->getMessage());
        }
        $attrs = (string) file_get_contents(base_path('.gitattributes'));
        $this->assertStringContainsString('/docs/screenshots export-ignore', $attrs);
        $this->assertStringContainsString('/tests export-ignore', $attrs);
    }
}
