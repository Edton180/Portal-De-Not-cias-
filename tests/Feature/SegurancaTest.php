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
use App\Models\Media;
use App\Models\NewsletterSubscriber;
use App\Support\Settings;
use App\Support\UrlGuard;
use Database\Seeders\DemoSeeder;
use Tests\TestCase;

class SegurancaTest extends TestCase
{
    public function test_commercial_profile_cannot_create_html_ads(): void
    {
        $this->actingAs($this->user(Role::Commercial))
            ->post('/painel/anuncios', ['name' => 'x', 'position' => 'header_top', 'type' => 'html', 'html' => '<script>alert(1)</script>', 'device' => 'all'])
            ->assertSessionHasErrors('type');
        $this->assertDatabaseMissing('ads', ['name' => 'x']);
    }

    public function test_reporter_cannot_delete_someone_elses_media(): void
    {
        $editor = $this->user(Role::Editor);
        $media = Media::create(['user_id' => $editor->id, 'path' => 'x/y.jpg', 'original_name' => 'y.jpg', 'mime' => 'image/jpeg', 'size' => 1]);

        $this->actingAs($this->user(Role::Reporter))->delete('/painel/midia/'.$media->id)->assertForbidden();
        $this->assertModelExists($media);
    }

    public function test_url_guard_blocks_internal_addresses(): void
    {
        foreach (['http://127.0.0.1/x', 'http://localhost:6379', 'http://169.254.169.254/latest/meta-data/', 'http://10.0.0.5/', 'http://192.168.0.1/', 'file:///etc/passwd'] as $url) {
            $this->assertFalse(UrlGuard::isPublic($url), $url);
        }
        $this->assertTrue(UrlGuard::isPublic('https://8.8.8.8/'));
    }

    public function test_custom_css_cannot_close_the_style_tag(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['theme.custom_css' => '</</stylestyle><script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>alert(1)', $this->get('/')->getContent());
    }

    public function test_reporter_can_preview_a_new_post(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs($this->user(Role::Reporter))
            ->post('/painel/noticias/preview', ['title' => 'Prévia de teste', 'body' => '<p>Texto</p>', 'category_id' => Category::first()->id])
            ->assertOk()->assertSee('Prévia de teste');
    }

    public function test_resubscribing_after_cancel_needs_confirmation_again(): void
    {
        $sub = NewsletterSubscriber::create(['email' => 'leitor@exemplo.com', 'token' => str_repeat('a', 48), 'confirmed_at' => now(), 'unsubscribed_at' => now()]);

        $this->post('/newsletter', ['email' => 'leitor@exemplo.com']);

        $this->assertNull($sub->fresh()->confirmed_at);
    }
}
