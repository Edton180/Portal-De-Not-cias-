<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Tests;

use App\Enums\PostStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        Theme::reset();
        // nenhum teste sai para a internet: o resultado é o mesmo aqui, no CI e na máquina de quem testa
        Http::preventStrayRequests();
    }

    protected function user(Role $role = Role::SuperAdmin, array $attrs = []): User
    {
        $name = $attrs['name'] ?? $role->label().' '.Str::random(4);

        return User::create(array_merge([
            'name' => $name, 'slug' => Str::slug($name), 'email' => Str::random(8).'@example.com',
            'password' => 'senha12345', 'role' => $role,
        ], $attrs));
    }

    protected function makePost(array $attrs = []): Post
    {
        $title = $attrs['title'] ?? 'Notícia de teste '.Str::random(5);

        return Post::create(array_merge([
            'type' => 'news', 'status' => PostStatus::Published->value, 'title' => $title, 'slug' => Post::uniqueSlug($title),
            'category_id' => Category::first()->id, 'body' => '<p>Primeiro.</p><p>Segundo.</p><p>Terceiro.</p><p>Quarto.</p><p>Quinto.</p><p>Sexto.</p>',
            'published_at' => now()->subMinutes(5), 'user_id' => $attrs['user_id'] ?? null,
        ], $attrs));
    }
}
