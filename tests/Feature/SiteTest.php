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
use App\Models\Category;
use App\Models\Comment;
use App\Models\NewsletterSubscriber;
use App\Models\NewsTip;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteTest extends TestCase
{
    public function test_public_pages_open(): void
    {
        $post = $this->makePost(['title' => 'Prefeitura anuncia obra', 'is_headline' => true]);
        $cat = $post->category;

        $this->get('/')->assertOk()->assertSee('Prefeitura anuncia obra');
        $this->get($cat->url())->assertOk()->assertSee($cat->name);
        $this->get($post->url())->assertOk()->assertSee('Prefeitura anuncia obra')->assertSee('Copiar link');
        foreach (['/ultimas-noticias', '/mais-lidas', '/videos', '/opiniao', '/busca?q=obra', '/contato', '/envie-sua-noticia', '/pagina/quem-somos', '/feed', '/sitemap.xml', '/sitemap-noticias.xml', '/sitemap-materias-1.xml', '/sitemap-paginas.xml', '/robots.txt', '/manifest.webmanifest', '/entrar'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/nao-existe-esta-editoria')->assertNotFound();
    }

    public function test_short_link_redirects_to_post(): void
    {
        $post = $this->makePost();
        $this->get('/n/'.$post->id)->assertRedirect($post->url());
    }

    public function test_drafts_and_scheduled_posts_are_hidden(): void
    {
        $draft = $this->makePost(['status' => PostStatus::Draft->value, 'title' => 'Rascunho secreto']);
        $future = $this->makePost(['published_at' => now()->addDay(), 'title' => 'Agendada amanhã']);

        $this->get($draft->url())->assertNotFound();
        $this->get($future->url())->assertNotFound();
        $this->get('/')->assertDontSee('Rascunho secreto')->assertDontSee('Agendada amanhã');
        $this->get('/n/'.$future->id)->assertNotFound();
    }

    public function test_old_category_url_redirects(): void
    {
        $post = $this->makePost();
        $this->get('/outra-editoria/'.$post->slug)->assertRedirect($post->url());
    }

    public function test_search_finds_post(): void
    {
        $this->makePost(['title' => 'Festival de açaí reúne produtores']);
        $this->get('/busca?q=açaí')->assertOk()->assertSee('Festival de açaí');
    }

    public function test_view_is_counted_once_per_session(): void
    {
        $post = $this->makePost();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0)')->get($post->url());
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0)')->get($post->url());
        $this->assertSame(1, (int) $post->fresh()->views);
    }

    public function test_bots_do_not_count_views(): void
    {
        $post = $this->makePost();
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get($post->url());
        $this->assertSame(0, (int) $post->fresh()->views);
    }

    public function test_comment_goes_to_moderation(): void
    {
        $post = $this->makePost();
        $this->post($post->url().'/comentar', ['name' => 'Ana', 'email' => 'ana@example.com', 'body' => 'Boa matéria', 'accept' => 1, 't' => time() - 10])
            ->assertRedirect();
        $this->assertSame('pending', Comment::first()->status);
        $this->get($post->url())->assertDontSee('Boa matéria');
        Comment::first()->update(['status' => 'approved']);
        $this->get($post->url())->assertSee('Boa matéria');
    }

    public function test_comment_honeypot_blocks_robots(): void
    {
        $post = $this->makePost();
        $this->post($post->url().'/comentar', ['name' => 'Bot', 'email' => 'b@example.com', 'body' => 'spam', 'accept' => 1, 'website' => 'x', 't' => time() - 10]);
        $this->assertSame(0, Comment::count());
    }

    public function test_comment_html_is_escaped(): void
    {
        $post = $this->makePost();
        $this->post($post->url().'/comentar', ['name' => 'X', 'email' => 'x@example.com', 'body' => 'oi <script>alert(1)</script>', 'accept' => 1, 't' => time() - 10]);
        Comment::first()->update(['status' => 'approved']);
        $this->get($post->url())->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_newsletter_double_opt_in(): void
    {
        Mail::fake();
        $this->post('/newsletter', ['email' => 'Leitor@Example.com'])->assertRedirect();
        $sub = NewsletterSubscriber::first();
        $this->assertSame('leitor@example.com', $sub->email);
        $this->assertNull($sub->confirmed_at);
        $this->get('/newsletter/confirmar/'.$sub->token)->assertOk();
        $this->assertNotNull($sub->fresh()->confirmed_at);
        $this->get('/newsletter/cancelar/'.$sub->token)->assertOk();
        $this->assertNotNull($sub->fresh()->unsubscribed_at);
    }

    public function test_reader_can_send_tip_with_attachment(): void
    {
        Storage::fake('tips');
        $this->post('/envie-sua-noticia', [
            'name' => 'Leitor', 'title' => 'Buraco na rua', 'message' => 'Está grande', 'accept' => 1,
            'attachment' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertRedirect()->assertSessionHas('status');
        $tip = NewsTip::first();
        $this->assertNotNull($tip->attachment_path);
        Storage::disk('tips')->assertExists($tip->attachment_path);
    }

    public function test_tip_rejects_php_files(): void
    {
        Storage::fake('tips');
        $this->post('/envie-sua-noticia', [
            'name' => 'X', 'title' => 'X', 'message' => 'X', 'accept' => 1,
            'attachment' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
        ])->assertSessionHasErrors('attachment');
    }

    public function test_live_updates_endpoint(): void
    {
        $post = $this->makePost(['type' => 'live']);
        $post->liveUpdates()->create(['body' => 'Primeira atualização']);
        $this->getJson($post->url().'/atualizacoes?depois=0')->assertOk()->assertJsonPath('last', $post->liveUpdates()->first()->id);
    }

    public function test_category_slug_cannot_use_reserved_words(): void
    {
        $this->actingAs($this->user())->post('/painel/editorias', ['name' => 'Painel', 'home_style' => 'grade'])->assertSessionHasErrors('slug');
        $this->assertNull(Category::where('slug', 'painel')->first());
    }

    public function test_breaking_bar_and_ads_txt(): void
    {
        $this->makePost(['title' => 'Urgente: ponte interditada', 'is_breaking' => true]);
        $this->get('/')->assertSee('Urgente: ponte interditada');
        $this->get('/ads.txt')->assertNotFound();
        Settings::set(['ads.adsense_client' => 'ca-pub-1234567890123456']);
        $this->get('/ads.txt')->assertOk()->assertSee('google.com, pub-1234567890123456, DIRECT');
    }
}
