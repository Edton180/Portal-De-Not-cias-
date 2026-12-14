<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\HomeSection;
use App\Models\MenuItem;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\Settings;
use App\Support\Theme;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class NewsroomTest extends TestCase
{
    private function payload(array $extra = []): array
    {
        return array_merge([
            'type' => 'news', 'title' => 'Câmara aprova projeto', 'category_id' => Category::first()->id,
            'body' => '<p>Texto <strong>forte</strong></p><script>alert(1)</script><p onclick="x()">Fim</p>',
            'tags' => 'política, câmara', 'action' => 'publish', 'allow_comments' => 1,
        ], $extra);
    }

    public function test_columnist_cannot_publish_only_send_to_review(): void
    {
        // colunista continua mandando para revisão (o repórter publica: veja AcessosTest)
        $reporter = $this->user(Role::Columnist);
        $this->actingAs($reporter)->post('/painel/noticias', $this->payload(['is_headline' => 1]))->assertRedirect();
        $post = Post::first();
        $this->assertSame(PostStatus::Review, $post->status);
        $this->assertFalse($post->is_headline);
        $this->assertSame($reporter->id, $post->user_id);
    }

    public function test_editor_publishes_and_html_is_cleaned(): void
    {
        $editor = $this->user(Role::Editor);
        $this->actingAs($editor)->post('/painel/noticias', $this->payload(['is_headline' => 1]))->assertRedirect();
        $post = Post::first();
        $this->assertTrue($post->isVisible());
        $this->assertTrue($post->is_headline);
        $this->assertStringNotContainsString('<script', $post->body);
        $this->assertStringNotContainsString('onclick', $post->body);
        $this->assertStringContainsString('<strong>forte</strong>', $post->body);
        $this->assertCount(2, $post->tags);
    }

    public function test_scheduled_post(): void
    {
        $this->actingAs($this->user(Role::Editor))->post('/painel/noticias', $this->payload(['published_at' => now()->addDays(2)->format('Y-m-d\TH:i')]));
        $post = Post::first();
        $this->assertTrue($post->isScheduled());
        $this->assertFalse($post->isVisible());
    }

    public function test_columnist_cannot_edit_others_or_published(): void
    {
        $reporter = $this->user(Role::Columnist);
        $other = $this->makePost(['status' => 'draft', 'user_id' => $this->user(Role::Reporter)->id]);
        $own = $this->makePost(['user_id' => $reporter->id]);
        $this->actingAs($reporter)->get('/painel/noticias/'.$other->id.'/edit')->assertForbidden();
        $this->actingAs($reporter)->get('/painel/noticias/'.$own->id.'/edit')->assertForbidden(); // já publicada
    }

    public function test_revision_is_saved_and_restored(): void
    {
        $editor = $this->user(Role::Editor);
        $this->actingAs($editor)->post('/painel/noticias', $this->payload(['title' => 'Versão 1']));
        $post = Post::first();
        $this->actingAs($editor)->put('/painel/noticias/'.$post->id, $this->payload(['title' => 'Versão 2']));
        $this->assertSame('Versão 2', $post->fresh()->title);
        $rev = $post->revisions()->first();
        $this->assertSame('Versão 1', $rev->title);
        $this->actingAs($editor)->post('/painel/noticias/'.$post->id.'/revisoes/'.$rev->id.'/restaurar');
        $this->assertSame('Versão 1', $post->fresh()->title);
    }

    public function test_cover_upload_creates_webp_versions(): void
    {
        $this->actingAs($this->user(Role::Editor))->post('/painel/noticias', $this->payload(['cover' => UploadedFile::fake()->image('capa.jpg', 3200, 1800)]));
        $post = Post::first();
        $this->assertNotNull($post->cover_path);
        $this->assertFileExists(public_path('uploads/'.$post->cover_path));
        $this->assertStringEndsWith('-medium.webp', (string) $post->coverUrl('medium'));
        // reduzida pelo lado maior (2400 px), mantendo a proporção: nada é cortado
        [$w, $h] = getimagesize(public_path('uploads/'.$post->cover_path));
        $this->assertSame([2400, 1350], [$w, $h]);
    }

    public function test_embed_is_rendered_from_url(): void
    {
        $this->actingAs($this->user(Role::Editor))->post('/painel/noticias', $this->payload(['body' => '<p>Veja:</p><figure class="embed" data-embed-url="https://www.youtube.com/watch?v=aqz-KE-bpKQ"></figure><figure class="embed" data-embed-url="https://evil.example/x"></figure>']));
        $post = Post::first();
        $this->assertStringNotContainsString('evil.example', $post->body);
        $this->get($post->url())->assertSee('youtube-nocookie.com/embed/aqz-KE-bpKQ', false);
    }

    public function test_permissions_by_role(): void
    {
        $map = [
            '/painel/anuncios' => [Role::Commercial, Role::Reporter],
            '/painel/usuarios' => [Role::Admin, Role::Editor],
            '/painel/temas' => [Role::Admin, Role::Editor],
            '/painel/pagina-inicial' => [Role::Editor, Role::Reporter],
            '/painel/comentarios' => [Role::Moderator, Role::Commercial],
            '/painel/sistema' => [Role::SuperAdmin, Role::Admin],
            '/painel/configuracoes/geral' => [Role::Admin, Role::Editor],
        ];
        foreach ($map as $url => [$allowed, $denied]) {
            $this->actingAs($this->user($allowed))->get($url)->assertOk();
            $this->actingAs($this->user($denied))->get($url)->assertForbidden();
        }
    }

    public function test_only_superadmin_manages_admins_and_cannot_be_removed(): void
    {
        $super = $this->user(Role::SuperAdmin);
        $admin = $this->user(Role::Admin);
        // dono não promove ninguém a administrador
        $this->actingAs($admin)->post('/painel/usuarios', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin', 'password' => 'senha12345', 'password_confirmation' => 'senha12345'])->assertSessionHasErrors('role');
        $this->actingAs($admin)->get('/painel/usuarios/'.$super->id.'/edit')->assertForbidden();
        // o único super admin não pode ser excluído nem rebaixado
        $other = $this->user(Role::SuperAdmin);
        $other->delete();
        $this->actingAs($super)->delete('/painel/usuarios/'.$super->id)->assertForbidden();
        $this->actingAs($admin)->delete('/painel/usuarios/'.$super->id)->assertForbidden();
        $this->assertNotNull(User::find($super->id));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $u = $this->user(Role::Editor, ['is_active' => false, 'email' => 'off@example.com']);
        $this->post('/entrar', ['email' => 'off@example.com', 'password' => 'senha12345'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_home_builder_reorder_toggle_and_preset(): void
    {
        $admin = $this->user();
        $ids = HomeSection::orderBy('position')->pluck('id')->reverse()->values()->all();
        $this->actingAs($admin)->postJson('/painel/pagina-inicial/ordem', ['ids' => $ids])->assertOk();
        $this->assertSame($ids[0], HomeSection::orderBy('position')->first()->id);

        $s = HomeSection::first();
        $this->actingAs($admin)->post('/painel/pagina-inicial/'.$s->id.'/ligar');
        $this->assertFalse($s->fresh()->is_active);

        $this->actingAs($admin)->post('/painel/pagina-inicial/modelo', ['preset' => 'enxuto']);
        $this->assertSame(['headlines', 'latest', 'most_read'], HomeSection::orderBy('position')->pluck('type')->all());
        $this->makePost();
        $this->get('/')->assertOk();
    }

    public function test_every_home_section_type_renders(): void
    {
        $this->makePost(['type' => 'video', 'video_url' => 'https://youtu.be/aqz-KE-bpKQ']);
        $this->makePost(['type' => 'opinion']);
        $this->makePost(['type' => 'live']);
        $tag = Tag::create(['name' => 'COP30', 'slug' => 'cop30']);
        $this->makePost()->tags()->attach($tag);
        HomeSection::query()->delete();
        foreach (array_keys(HomeSection::TYPES) as $i => $type) {
            HomeSection::create(['type' => $type, 'position' => $i, 'category_id' => $type === 'category' ? Category::first()->id : null, 'options' => ['tag' => 'cop30', 'html' => '<p>Aviso importante</p>', 'position' => 'home_carousel']]);
        }
        $this->get('/')->assertOk()->assertSee('Aviso importante')->assertSee('Envie sua notícia');
    }

    public function test_menu_with_submenu(): void
    {
        $admin = $this->user();
        $cat = Category::first();
        $this->actingAs($admin)->post('/painel/menus', ['location' => 'header', 'link_type' => 'url', 'url' => '/videos', 'label' => 'Região']);
        $parent = MenuItem::where('location', 'header')->first();
        $this->actingAs($admin)->post('/painel/menus', ['location' => 'header', 'link_type' => 'category', 'category_id' => $cat->id, 'parent_id' => $parent->id]);
        $this->get('/')->assertSee('submenu', false)->assertSee($cat->name);
    }

    public function test_theme_activation_and_customization(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->post('/painel/temas/gazeta/ativar')->assertRedirect();
        $this->get('/')->assertSee('theme-gazeta', false);
        $colors = config('themes.themes.gazeta.colors');
        $colors['primary'] = '#123456';
        $this->actingAs($admin)->put('/painel/temas/gazeta', ['layout' => 'revista', 'header' => 'esquerda', 'font_heading' => 'sans', 'font_body' => 'sans', 'radius' => 8, 'colors' => $colors]);
        Settings::flush();
        Theme::reset();
        $this->get('/')->assertSee('--c-primary:#123456', false)->assertSee('layout-revista', false);
    }

    public function test_settings_save_and_codes_only_for_superadmin(): void
    {
        $this->actingAs($this->user(Role::Admin))->put('/painel/configuracoes/geral', ['site' => ['name' => 'Meu Portal Teste']])->assertRedirect();
        Settings::flush();
        $this->assertSame('Meu Portal Teste', setting('site.name'));
        $this->actingAs($this->user(Role::Admin))->put('/painel/configuracoes/codigos', ['scripts' => ['head' => '<script>1</script>']])->assertForbidden();
        $this->actingAs($this->user(Role::SuperAdmin))->put('/painel/configuracoes/anuncios', ['ads' => ['adsense_client' => 'ca-pub-1234567890123456', 'inside_paragraph' => 3, 'inside_repeat' => 0, 'popup_hours' => 12, 'enabled' => 1]])->assertSessionHasNoErrors();
        Settings::flush();
        $this->assertSame('ca-pub-1234567890123456', setting('ads.adsense_client'));
        $this->assertTrue((bool) setting('ads.enabled'));
    }

    public function test_admin_screens_open_for_superadmin(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = $this->user();
        $post = Post::first();
        foreach (['/painel', '/painel/noticias', '/painel/noticias/create', '/painel/noticias/'.$post->id.'/edit', '/painel/midia', '/painel/editorias', '/painel/tags', '/painel/comentarios', '/painel/paginas', '/painel/menus', '/painel/pagina-inicial', '/painel/anuncios', '/painel/anuncios/create', '/painel/anuncios/posicoes', '/painel/anuncios/relatorio', '/painel/anuncios/relatorio/pdf', '/painel/anunciantes', '/painel/newsletter', '/painel/mensagens', '/painel/sugestoes', '/painel/usuarios', '/painel/temas', '/painel/temas/aurora/personalizar', '/painel/configuracoes/geral', '/painel/configuracoes/anuncios', '/painel/atividades', '/painel/sistema', '/painel/perfil'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->get('/')->assertOk();
    }
}
