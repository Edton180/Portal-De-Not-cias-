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
use App\Models\Ad;
use App\Models\Advertiser;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Abre todas as telas (site e painel) com dados de demonstração e exige que nenhuma dê erro 500. */
class VarreduraTest extends TestCase
{
    public function test_every_page_opens_without_server_errors(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = $this->user(Role::SuperAdmin);
        $post = Post::query()->whereNotNull('published_at')->first();
        $troca = [
            '{category}' => $post?->category?->slug ?? Category::first()->slug,
            '{slug}' => $post?->slug ?? 'x',
            '{post}' => (string) ($post?->id ?? 1),
            '{id}' => (string) ($post?->id ?? 1),
            '{page}' => '1',
            '{tab?}' => 'geral',
            '{theme}' => 'aurora',
            '{user}' => (string) $admin->id,
            '{ad}' => (string) (Ad::first()?->id ?? 1),
            '{advertiser}' => (string) (Advertiser::first()?->id ?? 1),
            '{token}' => 'x',
        ];
        $pg = Page::first();
        $tag = Tag::first();
        $erros = [];
        foreach (Route::getRoutes() as $rota) {
            if (! in_array('GET', $rota->methods(), true)) {
                continue;
            }
            $uri = $rota->uri();
            if (in_array($uri, ['install', 'up'], true) || str_contains($uri, 'baixar') || str_contains($uri, 'anexo') || str_contains($uri, '{file}') || str_contains($uri, '{message}') || str_contains($uri, '{tip}') || str_contains($uri, '{source}')) {
                continue;
            }
            $u = strtr($uri, $troca + ['{category:slug}' => Category::first()->slug]);
            if (str_starts_with($uri, 'painel/editorias/')) {
                $u = str_replace(Category::first()->slug, (string) Category::first()->id, $u);
            }
            if (str_starts_with($uri, 'pagina/')) {
                $u = 'pagina/'.($pg?->slug ?? 'x');
            }
            if (str_starts_with($uri, 'tag/')) {
                $u = 'tag/'.($tag?->slug ?? 'x');
            }
            if (str_starts_with($uri, 'autor/')) {
                $u = 'autor/'.(User::first()->slug ?? 'x');
            }
            foreach ([null, $admin] as $quem) {
                if ($quem && ! str_starts_with($uri, 'painel')) {
                    continue;
                }
                $r = $quem ? $this->actingAs($quem)->get('/'.ltrim($u, '/')) : $this->get('/'.ltrim($u, '/'));
                if ($r->getStatusCode() >= 500) {
                    $erros[] = $r->getStatusCode().' /'.$u.' '.mb_substr(strip_tags((string) ($r->exception?->getMessage() ?? '')), 0, 200);
                }
                if ($quem) {
                    auth()->logout();
                }
            }
        }
        $this->assertSame([], $erros, implode("\n", $erros));
    }
}
