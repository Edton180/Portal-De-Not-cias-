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
use Database\Seeders\DemoSeeder;
use Tests\TestCase;

class CoverCreditTest extends TestCase
{
    public function test_credit_is_written_below_the_photo_by_default(): void
    {
        $this->seed(DemoSeeder::class);
        $post = $this->makePost(['cover_path' => 'demo/capa.jpg', 'cover_credit' => 'Agência Brasil']);

        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringNotContainsString('credit-sobre', $html);
        $this->assertStringContainsString('— Foto: Agência Brasil', $html);
    }

    public function test_credit_can_sit_over_the_photo_in_a_corner(): void
    {
        $this->seed(DemoSeeder::class);
        $post = $this->makePost(['cover_path' => 'demo/capa.jpg', 'cover_credit' => 'Divulgação', 'cover_credit_position' => 'left']);

        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('<span class="credit-sobre credit-left">Divulgação</span>', $html);
        $this->assertStringNotContainsString('— Foto: Divulgação', $html);
    }

    public function test_editor_can_choose_the_corner_when_saving(): void
    {
        $this->seed(DemoSeeder::class);
        $post = $this->makePost(['cover_path' => 'demo/capa.jpg']);

        $this->actingAs($this->user(Role::Editor))
            ->get(route('admin.posts.edit', $post))->assertOk()
            ->assertSee('name="cover_credit_position"', false);
    }
}
