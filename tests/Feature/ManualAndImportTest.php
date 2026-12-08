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
use App\Models\Category;
use App\Models\ImportSource;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ManualAndImportTest extends TestCase
{
    public function test_manual_is_visible_to_staff_and_linked_in_the_sidebar(): void
    {
        $this->actingAs($this->user(Role::Reporter))
            ->get('/painel/manual')
            ->assertOk()
            ->assertSee('Manual do sistema')
            ->assertSee('Fontes automáticas')
            ->assertSee('Adicionar em massa');
    }

    public function test_manual_explains_how_to_replace_a_live_site_safely(): void
    {
        $this->actingAs($this->user())->get('/painel/manual')
            ->assertOk()
            ->assertSee('Trocar o site antigo por este portal', false)
            ->assertSee('banco de dados novo', false)
            ->assertSee('Voltar atrás', false)
            ->assertSee('Enviar arquivos grandes por aqui', false)
            ->assertSee('Limite de consultas do GitHub', false);
    }

    public function test_manual_requires_login(): void
    {
        $this->get('/painel/manual')->assertRedirect();
    }

    public function test_bulk_one_rejects_text_that_is_not_a_web_address(): void
    {
        $this->actingAs($this->user(Role::Editor))
            ->postJson('/painel/adicionar-em-massa/um', ['url' => 'isto não é um link', 'status' => 'draft'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);
    }

    public function test_bulk_one_needs_login(): void
    {
        $this->postJson('/painel/adicionar-em-massa/um', ['url' => 'https://exemplo.com/x'])
            ->assertUnauthorized();
    }

    public function test_source_step_returns_progress_fields_as_json(): void
    {
        $this->seed(DemoSeeder::class);
        Http::fake(['fonte.exemplo/*' => Http::response(
            '<?xml version="1.0"?><rss version="2.0"><channel><title>x</title></channel></rss>',
            200,
            ['Content-Type' => 'application/rss+xml'],
        )]);

        $source = ImportSource::create([
            'name' => 'Fonte de teste', 'type' => 'rss', 'url' => 'https://fonte.exemplo/feed',
            'category_id' => Category::first()->id, 'user_id' => $this->user(Role::Editor)->id,
        ]);

        $this->actingAs($this->user(Role::Editor))
            ->postJson('/painel/fontes/'.$source->id.'/buscar-passo')
            ->assertOk()
            ->assertJsonStructure(['created', 'skipped', 'pending', 'errors', 'status']);
    }
}
