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
use App\Models\RadioPlaylist;
use App\Models\RadioTrack;
use App\Support\AutoDj;
use App\Support\LiveMedia;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RadioAutoDjTest extends TestCase
{
    use RefreshDatabase;

    private function track(string $title, int $duration, bool $active = true): RadioTrack
    {
        return RadioTrack::create(['title' => $title, 'artist' => 'Banda', 'file' => strtolower($title).'.mp3', 'duration' => $duration, 'size' => 1000, 'active' => $active]);
    }

    private function autoOn(array $extra = []): void
    {
        Settings::set(array_merge(['radio.enabled' => true, 'radio.mode' => 'autodj', 'radio.name' => 'Rádio Própria'], $extra));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_autodj_picks_track_and_offset_from_the_clock_and_loops(): void
    {
        $a = $this->track('Alfa', 100);
        $b = $this->track('Beta', 200);
        $this->autoOn();
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 0, 1, 10)); // 70 s depois da meia-noite
        $now = AutoDj::now();
        $this->assertSame($a->id, $now['track']->id);
        $this->assertSame(70, $now['offset']);
        $this->assertSame(30, $now['remaining']);
        $this->assertSame($b->id, $now['next']->id);
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 0, 2, 0)); // 120 s: já na segunda
        $this->assertSame($b->id, AutoDj::now()['track']->id);
        $this->assertSame(20, AutoDj::now()['offset']);
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 0, 5, 0)); // 300 s = um ciclo inteiro: volta ao começo
        $this->assertSame($a->id, AutoDj::now()['track']->id);
        $this->assertSame(0, AutoDj::now()['offset']);
    }

    public function test_inactive_and_unmeasured_tracks_never_play(): void
    {
        $this->track('Mudo', 0);
        $this->track('Desligada', 120, false);
        $this->autoOn();
        $this->assertFalse(AutoDj::available());
        $this->assertFalse(LiveMedia::radioOn());
        $this->get('/radio')->assertNotFound();
        $ok = $this->track('Boa', 90);
        $this->assertTrue(LiveMedia::radioOn());
        $this->assertSame($ok->id, AutoDj::now()['track']->id);
    }

    public function test_playlist_order_and_shuffle_are_the_same_for_everyone(): void
    {
        $a = $this->track('A', 60);
        $b = $this->track('B', 60);
        $c = $this->track('C', 60);
        $pl = RadioPlaylist::create(['name' => 'Lista']);
        $pl->tracks()->sync([$c->id => ['position' => 1], $a->id => ['position' => 2], $b->id => ['position' => 3]]);
        $this->assertSame(['C', 'A', 'B'], array_map(fn ($t) => $t->title, AutoDj::queue($pl->id)));
        $pl->update(['shuffle' => true]);
        $day = Carbon::create(2026, 12, 9);
        $one = array_map(fn ($t) => $t->id, AutoDj::queue($pl->id, $day));
        $two = array_map(fn ($t) => $t->id, AutoDj::queue($pl->id, $day));
        $this->assertSame($one, $two);
        $this->assertEqualsCanonicalizing([$a->id, $b->id, $c->id], $one);
    }

    public function test_program_on_air_can_use_its_own_playlist(): void
    {
        $a = $this->track('Pop', 100);
        $b = $this->track('Calma', 100);
        $pop = RadioPlaylist::create(['name' => 'Pop']);
        $pop->tracks()->sync([$a->id => ['position' => 1]]);
        $calma = RadioPlaylist::create(['name' => 'Calma']);
        $calma->tracks()->sync([$b->id => ['position' => 1]]);
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 12, 0, 0));
        $this->autoOn(['radio.playlist' => $calma->id, 'radio.grade' => [
            ['name' => 'Hora do Pop', 'from' => '11:00', 'to' => '13:00', 'days' => [0, 1, 2, 3, 4, 5, 6], 'playlist' => $pop->id],
        ]]);
        $this->assertSame($a->id, AutoDj::now()['track']->id);
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 15, 0, 0));
        $this->assertSame($b->id, AutoDj::now()['track']->id);
    }

    public function test_endpoint_and_player_in_autodj_mode(): void
    {
        $a = $this->track('Alfa', 100);
        $this->track('Beta', 100);
        $this->autoOn(['radio.places' => ['topbar']]);
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 0, 0, 30));
        $this->getJson('/radio/agora')->assertOk()->assertJsonPath('mode', 'autodj')->assertJsonPath('track.id', $a->id)->assertJsonPath('track.offset', 30)->assertJsonPath('song.title', 'Alfa')->assertJsonPath('song.artist', 'Banda');
        $html = $this->get('/radio')->assertOk()->getContent();
        $this->assertStringContainsString('data-mode="autodj"', $html);
        $this->assertStringContainsString('data-radio-toggle', $html);
        $this->assertStringContainsString('Banda — Alfa', $html);
    }

    public function test_stream_mode_is_untouched(): void
    {
        $this->track('Alfa', 100);
        Settings::set(['radio.enabled' => true, 'radio.mode' => 'stream', 'radio.stream' => 'https://s.exemplo.com/live']);
        $this->assertTrue(LiveMedia::radioOn());
        $this->get('/radio')->assertOk()->assertSee('data-mode="stream"', false)->assertSee('data-stream="https://s.exemplo.com/live"', false);
        $this->getJson('/radio/agora')->assertOk()->assertJsonPath('track', null);
    }

    public function test_studio_requires_permission_and_uploads_valid_audio_only(): void
    {
        $this->get('/painel/radio')->assertRedirect();
        $this->actingAs($this->user(Role::Reporter))->get('/painel/radio')->assertForbidden();
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->get('/painel/radio')->assertOk()->assertSee('Enviar músicas')->assertSee('Listas de reprodução');

        $mp3 = sys_get_temp_dir().'/musica-teste.mp3';
        file_put_contents($mp3, "ID3\x03\x00\x00\x00\x00\x00\x00".str_repeat("\xFF\xFB\x90\x44\x00", 400));
        $res = $this->actingAs($admin)->postJson('/painel/radio/faixas', ['file' => new UploadedFile($mp3, 'Minha_Musica-Boa.mp3', 'audio/mpeg', null, true), 'duration' => '185.4', 'artist' => 'Fulano']);
        $res->assertOk();
        $track = RadioTrack::first();
        $this->assertSame('Minha Musica Boa', $track->title);
        $this->assertSame(185, $track->duration);
        $this->assertFileExists($track->path());
        $this->assertStringEndsWith('.mp3', $track->file);

        // arquivo que finge ser música é recusado e nada é gravado
        $fake = sys_get_temp_dir().'/falso.mp3';
        file_put_contents($fake, '<?php echo 1;');
        $this->actingAs($admin)->postJson('/painel/radio/faixas', ['file' => new UploadedFile($fake, 'falso.mp3', 'audio/mpeg', null, true), 'duration' => '100'])->assertStatus(422);
        $this->assertSame(1, RadioTrack::count());
        $php = sys_get_temp_dir().'/shell.php';
        file_put_contents($php, "ID3\x03\x00\x00\x00\x00\x00\x00".str_repeat("\xFF\xFB\x90\x44\x00", 400));
        $this->actingAs($admin)->postJson('/painel/radio/faixas', ['file' => new UploadedFile($php, 'shell.php', 'audio/mpeg', null, true), 'duration' => '100'])->assertStatus(422);
        $this->assertSame(1, RadioTrack::count());

        // editar, desativar e excluir (apaga o arquivo)
        $this->actingAs($admin)->put('/painel/radio/faixas/'.$track->id, ['title' => 'Novo título', 'artist' => ''])->assertSessionHasNoErrors();
        $track->refresh();
        $this->assertSame('Novo título', $track->title);
        $this->assertFalse($track->active);
        $file = $track->path();
        $this->actingAs($admin)->delete('/painel/radio/faixas/'.$track->id);
        $this->assertFileDoesNotExist($file);
        $this->assertSame(0, RadioTrack::count());
    }

    public function test_studio_playlists_and_settings_flow(): void
    {
        $admin = $this->user(Role::Admin);
        $a = $this->track('Alfa', 100);
        $b = $this->track('Beta', 100);
        $this->actingAs($admin)->post('/painel/radio/listas', ['name' => 'Manhã'])->assertSessionHasNoErrors();
        $pl = RadioPlaylist::first();
        $this->actingAs($admin)->put('/painel/radio/listas/'.$pl->id, ['name' => 'Manhã', 'shuffle' => '1', 'tracks' => [$b->id, $a->id], 'order' => [$a->id => 2, $b->id => 1]])->assertSessionHasNoErrors();
        $this->assertTrue($pl->fresh()->shuffle);
        $this->assertSame(['Beta', 'Alfa'], $pl->fresh()->tracks->pluck('title')->all());

        // ligar a rádio própria SEM link de stream, escolher a lista e ligar a lista a um programa
        $this->actingAs($admin)->put('/painel/configuracoes/aovivo', [
            'radio' => ['enabled' => '1', 'mode' => 'autodj', 'playlist' => $pl->id, 'name' => 'Minha Rádio', 'grade' => [['name' => 'Manhã Pop', 'from' => '06:00', 'to' => '09:00', 'days' => ['1', '2'], 'playlist' => $pl->id]]],
            'float' => ['side' => 'right'],
        ])->assertSessionHasNoErrors();
        $this->assertTrue(LiveMedia::radioOn());
        $this->assertSame($pl->id, (int) setting('radio.playlist'));
        $this->assertSame($pl->id, LiveMedia::radioRows()[0]['playlist']);
        $this->actingAs($admin)->put('/painel/configuracoes/aovivo', ['radio' => ['mode' => 'autodj', 'playlist' => 9999], 'float' => ['side' => 'right']])->assertSessionHasErrors('radio.playlist');

        $this->actingAs($admin)->delete('/painel/radio/listas/'.$pl->id);
        $this->assertNull(setting('radio.playlist') ?: null);
        $this->assertSame(2, RadioTrack::count());
    }

    public function test_nothing_new_in_a_fresh_install(): void
    {
        $this->assertFalse(LiveMedia::radioOn());
        $this->get('/radio')->assertNotFound();
        $this->get('/radio/agora')->assertNotFound();
    }
}
