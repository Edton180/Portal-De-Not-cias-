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
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\User;
use Tests\TestCase;

class PostPreviewTest extends TestCase
{
    private function payload(array $extra = []): array
    {
        return array_merge([
            'type' => 'news',
            'title' => 'Prévia ao vivo',
            'category_id' => Category::first()->id,
            'body' => '<p>Texto <strong>forte</strong></p><script>alert(1)</script><p onclick="x()">Fim</p>',
            'tags' => 'teste, prévia',
        ], $extra);
    }

    public function test_anonymous_gets_404_on_draft_public_url(): void
    {
        $post = $this->makePost(['status' => PostStatus::Draft, 'user_id' => $this->user(Role::Reporter)->id]);

        $this->get($post->url())->assertNotFound();
    }

    public function test_anonymous_live_preview_requires_login(): void
    {
        $this->postJson('/painel/noticias/preview', $this->payload())->assertUnauthorized();
    }

    public function test_reporter_cannot_preview_others_draft(): void
    {
        $owner = $this->user(Role::Reporter);
        $other = $this->user(Role::Reporter);
        $post = $this->makePost(['status' => PostStatus::Draft, 'user_id' => $owner->id]);

        $this->actingAs($other)->get('/painel/noticias/'.$post->id.'/previa')->assertForbidden();
        $this->actingAs($other)->postJson('/painel/noticias/'.$post->id.'/preview', $this->payload())->assertForbidden();
        $this->actingAs($other)->get($post->url())->assertNotFound();
    }

    public function test_editor_can_open_saved_preview(): void
    {
        $post = $this->makePost(['status' => PostStatus::Draft, 'user_id' => $this->user(Role::Reporter)->id]);

        $this->actingAs($this->user(Role::Editor))
            ->get('/painel/noticias/'.$post->id.'/previa')
            ->assertRedirect($post->url());

        $this->actingAs($this->user(Role::Editor))
            ->get($post->url())
            ->assertOk()
            ->assertSee('Pré-visualização', false);
    }

    public function test_live_preview_renders_new_post_without_saving(): void
    {
        $response = $this->actingAs($this->user(Role::Editor))
            ->postJson('/painel/noticias/preview', $this->payload());

        $response->assertOk()
            ->assertSee('Prévia ao vivo', false)
            ->assertSee('Prévia não salva', false)
            ->assertSee('<strong>forte</strong>', false)
            ->assertDontSee('<script>alert', false)
            ->assertDontSee('onclick', false)
            ->assertDontSee('<link rel="canonical"', false)
            ->assertDontSee('application/ld+json', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame(0, Post::count());
        $this->assertSame(0, PostRevision::count());
    }

    public function test_live_preview_of_existing_post_does_not_change_it(): void
    {
        $editor = $this->user(Role::Editor);
        $post = $this->makePost(['title' => 'Título salvo', 'user_id' => $editor->id]);
        $updatedAt = $post->updated_at;

        $response = $this->actingAs($editor)->postJson(
            '/painel/noticias/'.$post->id.'/preview',
            $this->payload(['title' => 'Título digitado agora'])
        );

        $response->assertOk()->assertSee('Título digitado agora', false);
        $fresh = $post->fresh();
        $this->assertSame('Título salvo', $fresh->title);
        $this->assertTrue($fresh->updated_at->equalTo($updatedAt));
        $this->assertSame(0, $post->revisions()->count());
        $this->assertSame(1, Post::count());
    }

    public function test_reporter_can_live_preview_own_draft(): void
    {
        $reporter = $this->user(Role::Reporter);
        $post = $this->makePost(['status' => PostStatus::Draft, 'user_id' => $reporter->id]);

        $this->actingAs($reporter)
            ->postJson('/painel/noticias/'.$post->id.'/preview', $this->payload())
            ->assertOk()
            ->assertSee('Prévia não salva', false);
    }
}
