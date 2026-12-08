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
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AcessosTest extends TestCase
{
    public function test_reporter_writes_publishes_and_edits_own_published_post(): void
    {
        $this->seed(DemoSeeder::class);
        $reporter = $this->user(Role::Reporter);
        $post = $this->makePost(['user_id' => $reporter->id, 'status' => PostStatus::Published, 'published_at' => now()->subHour()]);

        $this->assertTrue($reporter->hasPermission('posts.publish'));
        $this->actingAs($reporter)->get(route('admin.posts.edit', $post))->assertOk();
        $this->actingAs($reporter)->get(route('admin.posts.edit', $this->makePost()))->assertForbidden();
    }

    public function test_super_admin_chooses_what_each_role_can_do(): void
    {
        $super = $this->user(Role::SuperAdmin);
        $comercial = $this->user(Role::Commercial);
        $this->actingAs($comercial)->get('/painel/noticias')->assertForbidden();

        $this->actingAs($super)->put('/painel/perfis-de-acesso', ['roles' => ['commercial' => ['ads.manage', 'posts.create', 'system.manage']]])->assertSessionHas('success');

        $this->assertTrue($comercial->fresh()->hasPermission('posts.create'));
        $this->assertFalse($comercial->fresh()->hasPermission('system.manage'), 'Sistema é só do super admin');
        $this->assertFalse($this->user(Role::Editor)->hasPermission('posts.publish'), 'perfil sem nada marcado fica sem acesso');

        $this->actingAs($super)->put('/painel/perfis-de-acesso', ['restore' => 1]);
        $this->assertTrue($this->user(Role::Editor)->hasPermission('posts.publish'));
    }

    public function test_only_super_admin_edits_role_access(): void
    {
        $this->actingAs($this->user(Role::Admin))->put('/painel/perfis-de-acesso', ['roles' => ['admin' => ['system.manage']]])->assertForbidden();
    }

    public function test_super_admin_chooses_access_for_one_person(): void
    {
        $super = $this->user(Role::SuperAdmin);
        $pessoa = $this->user(Role::Reporter);

        $this->actingAs($super)->put(route('admin.users.update', $pessoa), [
            'name' => $pessoa->name, 'email' => $pessoa->email, 'role' => 'reporter', 'is_active' => 1,
            'access_mode' => 'custom', 'access' => ['posts.create', 'ads.manage'],
        ])->assertSessionHasNoErrors();
        $pessoa->refresh();
        $this->assertTrue($pessoa->hasPermission('ads.manage'));
        $this->assertFalse($pessoa->hasPermission('posts.publish'));
        $this->assertTrue($this->user(Role::Reporter)->hasPermission('posts.publish'), 'os outros repórteres seguem o perfil');

        $this->actingAs($super)->put(route('admin.users.update', $pessoa), ['name' => $pessoa->name, 'email' => $pessoa->email, 'role' => 'reporter', 'is_active' => 1, 'access_mode' => 'role']);
        $this->assertNull($pessoa->fresh()->permissions);
    }

    public function test_super_admin_creates_edits_password_and_deletes_users(): void
    {
        $super = $this->user(Role::SuperAdmin);
        $this->actingAs($super)->post(route('admin.users.store'), ['name' => 'Nova Repórter', 'email' => 'nova@exemplo.com', 'role' => 'reporter', 'password' => 'senha-forte-1', 'password_confirmation' => 'senha-forte-1', 'is_active' => 1])->assertSessionHasNoErrors();
        $nova = User::where('email', 'nova@exemplo.com')->firstOrFail();

        // troca a senha sem saber a antiga
        $this->actingAs($super)->put(route('admin.users.update', $nova), ['name' => 'Nova Repórter', 'email' => 'nova@exemplo.com', 'role' => 'reporter', 'is_active' => 1, 'password' => 'outra-senha-2', 'password_confirmation' => 'outra-senha-2'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->post('/entrar', ['email' => 'nova@exemplo.com', 'password' => 'outra-senha-2']);
        $this->assertAuthenticatedAs($nova->fresh());
        auth()->logout();

        $this->actingAs($super)->delete(route('admin.users.destroy', $nova), ['transfer_to' => $super->id])->assertSessionHas('success');
        $this->assertNull(User::find($nova->id));
    }

    public function test_users_screen_shows_editable_matrix_to_super_admin(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin))->get('/painel/usuarios')->assertOk()->assertSee('Salvar acessos')->assertSee('name="roles[reporter][]"', false);
        $this->actingAs($this->user(Role::Admin))->get('/painel/usuarios')->assertOk()->assertDontSee('Salvar acessos');
    }

    public function test_super_admin_sets_a_reporter_photo_and_it_shows_on_the_post(): void
    {
        $this->seed(DemoSeeder::class);
        $reporter = $this->user(Role::Reporter);
        $this->actingAs($this->user(Role::SuperAdmin))->put(route('admin.users.update', $reporter), [
            'name' => $reporter->name, 'email' => $reporter->email, 'role' => 'reporter', 'is_active' => 1,
            'avatar' => UploadedFile::fake()->image('rosto.jpg', 300, 300),
        ])->assertSessionHasNoErrors();
        $reporter->refresh();
        $this->assertNotNull($reporter->avatar_path);

        $post = $this->makePost(['user_id' => $reporter->id]);
        $this->get($post->url())->assertOk()->assertSee($reporter->avatarUrl(), false);
    }
}
