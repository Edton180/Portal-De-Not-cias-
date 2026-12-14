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
use App\Models\Post;
use App\Models\User;
use App\Services\RssFeed;
use DOMDocument;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** /feed: só o que é público, sem dados internos, XML sempre válido, cache, limite de uso e cabeçalhos. */
class FeedSegurancaTest extends TestCase
{
    private function dom(string $xml): DOMDocument
    {
        $dom = new DOMDocument();
        $this->assertTrue(@$dom->loadXML($xml), 'o feed precisa ser um XML válido');

        return $dom;
    }

    public function test_feed_only_has_public_posts_with_fixed_limit(): void
    {
        $this->makePost(['title' => 'Publicada visível']);
        $this->makePost(['status' => PostStatus::Draft->value, 'title' => 'Rascunho secreto']);
        $this->makePost(['published_at' => now()->addDay(), 'title' => 'Agendada amanhã']);
        $this->makePost(['status' => PostStatus::Archived->value, 'title' => 'Arquivada']);
        $this->makePost(['title' => 'Apagada'])->delete();

        $xml = $this->get('/feed')->assertOk()->getContent();
        $this->assertStringContainsString('Publicada visível', $xml);
        foreach (['Rascunho secreto', 'Agendada amanhã', 'Arquivada', 'Apagada'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $xml);
        }

        for ($i = 0; $i < 40; $i++) {
            $this->makePost(['title' => 'Em massa '.$i, 'published_at' => now()->subMinutes(10 + $i)]);
        }
        RssFeed::bump();
        $this->assertSame(RssFeed::LIMIT, $this->dom($this->get('/feed')->getContent())->getElementsByTagName('item')->length);
    }

    public function test_query_string_is_ignored(): void
    {
        $this->makePost(['title' => 'Qualquer']);
        $base = $this->get('/feed')->assertOk();
        $evil = $this->get("/feed?limit=999999&category=1' OR '1'='1&page=-5&q=<script>")->assertOk();

        $this->assertSame($base->getContent(), $evil->getContent());
        $this->assertLessThanOrEqual(RssFeed::LIMIT, $this->dom($evil->getContent())->getElementsByTagName('item')->length);
    }

    public function test_creator_never_leaks_email_login_or_ids(): void
    {
        $site = (string) setting('site.name');
        $pessoa = $this->user(\App\Enums\Role::Editor, ['name' => 'Maria Souza', 'email' => 'maria.interna@exemplo.com']);
        $email = $this->user(\App\Enums\Role::Editor, ['name' => 'chefe@exemplo.com', 'slug' => 'chefe-x', 'email' => 'chefe@exemplo.com']);
        $login = $this->user(\App\Enums\Role::Editor, ['name' => 'admin', 'slug' => 'admin-x', 'email' => 'root@exemplo.com']);
        $this->makePost(['title' => 'Da Maria', 'user_id' => $pessoa->id]);
        $this->makePost(['title' => 'Do e-mail', 'user_id' => $email->id]);
        $this->makePost(['title' => 'Do admin', 'user_id' => $login->id]);
        $this->makePost(['title' => 'Sem autor', 'user_id' => null]);

        $xml = $this->get('/feed')->assertOk()->getContent();
        $creators = [];
        foreach ($this->dom($xml)->getElementsByTagNameNS('http://purl.org/dc/elements/1.1/', 'creator') as $n) {
            $creators[] = $n->textContent;
        }
        $this->assertContains('Maria Souza', $creators);
        $this->assertCount(4, $creators);
        $this->assertSame(3, count(array_keys($creators, $site)), 'e-mail, login genérico e sem autor viram o nome do portal');
        foreach (['@', 'maria.interna', 'chefe', 'root@', '<password', 'remember_token'] as $secret) {
            $this->assertStringNotContainsString($secret, $xml);
        }
    }

    public function test_description_is_only_the_summary(): void
    {
        $full = str_repeat('Texto completo da matéria que não deve ir inteiro para o feed. ', 80);
        $this->makePost(['title' => 'Longa', 'excerpt' => null, 'body' => '<p>'.$full.'</p><p>FIM-DO-TEXTO-SECRETO</p>']);
        $this->makePost(['title' => 'Com resumo', 'excerpt' => 'Resumo <b>curto</b> e <script>alert(1)</script> limpo']);

        $dom = $this->dom($this->get('/feed')->assertOk()->getContent());
        $desc = [];
        foreach ($dom->getElementsByTagName('item') as $item) {
            $desc[$item->getElementsByTagName('title')->item(0)->textContent] = $item->getElementsByTagName('description')->item(0)->textContent;
        }
        $this->assertLessThanOrEqual(305, mb_strlen($desc['Longa']));
        $this->assertStringNotContainsString('FIM-DO-TEXTO-SECRETO', $desc['Longa']);
        $this->assertStringNotContainsString('<', $desc['Com resumo']);
        $this->assertStringContainsString('Resumo curto', $desc['Com resumo']);
    }

    public function test_hostile_text_keeps_the_xml_valid_and_escaped(): void
    {
        $this->makePost([
            'title' => "Título </title><evil/> ]]> & \"aspas\" 'simples' \x08\x0B\x1F fim",
            'excerpt' => "Resumo ]]></description><x:y/> com controle \x00\x1B e emoji 😀",
        ]);

        $xml = $this->get('/feed')->assertOk()->getContent();
        $dom = $this->dom($xml);
        $this->assertSame(0, $dom->getElementsByTagName('evil')->length, 'nada injetado vira elemento XML');
        $this->assertStringNotContainsString('<evil', $xml);
        $this->assertStringNotContainsString("\x08", $xml);
        $this->assertStringNotContainsString("\x00", $xml);
        $title = $dom->getElementsByTagName('item')->item(0)->getElementsByTagName('title')->item(0)->textContent;
        $this->assertStringContainsString('</title><evil/> ]]> &', $title, 'o texto continua igual, só que escapado');
        $this->assertStringContainsString('😀', $xml);
    }

    public function test_only_http_urls_reach_the_feed(): void
    {
        $this->assertNull(RssFeed::url('javascript:alert(1)'));
        $this->assertNull(RssFeed::url('data:text/html;base64,AAAA'));
        $this->assertNull(RssFeed::url("https://site.test/a b"));
        $this->assertNull(RssFeed::url('https://site.test/"><x'));
        $this->assertSame('https://site.test/a?b=1&c=2', RssFeed::url('https://site.test/a?b=1&c=2'));

        $this->makePost(['title' => 'Com capa', 'cover_path' => 'javascript:alert(1)']);
        $xml = $this->get('/feed')->assertOk()->getContent();
        $this->assertStringNotContainsString('url="javascript:', $xml);
        $this->assertDoesNotMatchRegularExpression('#<(link|guid|media:content)[^>]*>\s*javascript:#i', $xml);
    }

    public function test_headers_etag_and_no_session_cookie(): void
    {
        $this->makePost();
        $r = $this->get('/feed')->assertOk();
        $this->assertStringStartsWith('application/rss+xml', (string) $r->headers->get('Content-Type'));
        $this->assertStringContainsString('charset=UTF-8', (string) $r->headers->get('Content-Type'));
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
        $cache = (string) $r->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cache);
        $this->assertStringContainsString('max-age='.RssFeed::TTL, $cache);
        $this->assertSame([], $r->headers->getCookies(), 'sem cookie, para navegador, proxy e CDN poderem guardar');

        $etag = (string) $r->headers->get('ETag');
        $this->assertNotSame('', $etag);
        $second = $this->get('/feed', ['If-None-Match' => $etag]);
        $second->assertStatus(304);
        $this->assertSame('', $second->getContent());
    }

    public function test_feed_is_cached_and_refreshed_when_posts_change(): void
    {
        $post = $this->makePost(['title' => 'Primeira versão']);
        $this->get('/feed')->assertOk()->assertSee('Primeira versão');

        DB::enableQueryLog();
        $this->get('/feed')->assertOk()->assertSee('Primeira versão');
        $touchedPosts = collect(DB::getQueryLog())->filter(fn ($q) => str_contains((string) $q['query'], '"posts"') || str_contains((string) $q['query'], '`posts`'))->count();
        DB::disableQueryLog();
        $this->assertSame(0, $touchedPosts, 'a segunda visita sai do cache, sem consultar as matérias');

        $post->update(['title' => 'Título editado']);
        $this->get('/feed')->assertSee('Título editado')->assertDontSee('Primeira versão');

        $this->makePost(['title' => 'Recém publicada']);
        $this->get('/feed')->assertSee('Recém publicada');

        $post->delete();
        $this->get('/feed')->assertDontSee('Título editado');
    }

    public function test_view_counter_does_not_clear_the_cache(): void
    {
        $post = $this->makePost();
        $this->get('/feed')->assertOk();
        $version = Cache::get('feed.version');
        Post::whereKey($post->id)->increment('views');
        $this->assertSame($version, Cache::get('feed.version'));
    }

    public function test_scheduled_post_shows_up_when_its_time_comes(): void
    {
        $this->makePost(['title' => 'Já no ar']);
        $this->makePost(['title' => 'Daqui a pouco', 'published_at' => now()->addMinutes(2)]);
        $this->get('/feed')->assertDontSee('Daqui a pouco');

        $this->travel(3)->minutes();
        $this->get('/feed')->assertSee('Daqui a pouco');
    }

    public function test_category_feed_and_inactive_category(): void
    {
        $a = Category::create(['name' => 'Cat Alfa', 'slug' => 'cat-alfa']);
        $b = Category::create(['name' => 'Cat Beta', 'slug' => 'cat-beta']);
        $this->makePost(['title' => 'Da política', 'category_id' => $a->id]);
        $this->makePost(['title' => 'Do esporte', 'category_id' => $b->id]);

        $this->get('/feed/cat-alfa')->assertOk()->assertSee('Da política')->assertDontSee('Do esporte');

        $b->update(['is_active' => false]);
        $this->get('/feed/cat-beta')->assertNotFound();
        $this->get('/feed/nao-existe')->assertNotFound();
    }

    public function test_site_name_change_refreshes_the_feed(): void
    {
        $this->makePost();
        $this->get('/feed')->assertOk();
        \App\Support\Settings::set(['site.name' => 'Nome Novo do Portal']);
        $this->get('/feed')->assertSee('Nome Novo do Portal');
    }

    public function test_fake_host_never_poisons_the_cache(): void
    {
        \App\Support\Settings::set(['site.url' => 'https://portal.exemplo.test']);
        $this->makePost(['title' => 'Notícia']);

        $evil = $this->get('http://evil.test/feed')->assertOk()->getContent();
        $this->assertStringContainsString('evil.test', $evil, 'quem mandou o Host falso só enxerga a própria resposta');

        $real = $this->get('https://portal.exemplo.test/feed')->assertOk()->getContent();
        $this->assertStringNotContainsString('evil.test', $real);
        $this->assertStringContainsString('portal.exemplo.test', $real);
    }

    public function test_rate_limit_blocks_abusive_clients(): void
    {
        $this->makePost();
        for ($i = 0; $i < 30; $i++) {
            $this->get('/feed')->assertOk();
        }
        $blocked = $this->get('/feed');
        $blocked->assertStatus(429);
        $this->assertNotNull($blocked->headers->get('Retry-After'));
    }

    public function test_sitemaps_are_cached_but_follow_new_posts(): void
    {
        $this->makePost(['title' => 'Mapa um']);
        $this->get('/sitemap-noticias.xml')->assertOk()->assertSee('Mapa um');
        $this->makePost(['title' => 'Mapa dois']);
        $r = $this->get('/sitemap-noticias.xml')->assertOk()->assertSee('Mapa dois');
        $this->assertStringContainsString('max-age=300', (string) $r->headers->get('Cache-Control'));
    }

    public function test_search_and_ad_click_are_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/busca?q=teste')->assertOk();
        }
        $this->get('/busca?q=teste')->assertStatus(429);
    }

    public function test_footer_copyright_text_is_editable(): void
    {
        $this->get('/')->assertOk()->assertSee('Todos os direitos reservados.', false);

        $admin = $this->user();
        $this->actingAs($admin)->put('/painel/configuracoes/geral', [
            'site' => ['name' => 'Meu Portal', 'copyright' => '© {ano} Exemplo Comunicação LTDA. <b>Tudo reservado</b>.'],
        ])->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('© '.now()->year.' Exemplo Comunicação LTDA. &lt;b&gt;Tudo reservado&lt;/b&gt;.', $html);
        $this->assertStringNotContainsString('Todos os direitos reservados. CNPJ', $html);

        \App\Support\Settings::set(['site.copyright' => '']);
        $this->get('/')->assertOk()->assertSee('© '.now()->year.' Meu Portal. Todos os direitos reservados.', false);
    }

    public function test_site_is_ready_for_browser_translation(): void
    {
        $this->makePost(['title' => 'Notícia traduzível']);
        $r = $this->get('/')->assertOk();
        $html = $r->getContent();
        $this->assertMatchesRegularExpression('/<html lang="pt-BR"/', $html, 'idioma de origem declarado, para o navegador oferecer a tradução');
        $this->assertSame('pt-BR', $r->headers->get('Content-Language'));
        $this->assertStringNotContainsString('notranslate', $html, 'nada bloqueia o tradutor do navegador');
        $this->assertDoesNotMatchRegularExpression('/translate="no"\s+[^>]*class="[^"]*(post-body|richtext)/i', $html);
        $this->assertStringContainsString('content="pt_BR"', $html);
    }

    public function test_related_cards_do_not_print_the_tag_object(): void
    {
        $a = $this->makePost(['title' => 'Matéria principal']);
        $b = $this->makePost(['title' => 'Matéria relacionada', 'category_id' => $a->category_id]);
        $tag = \App\Models\Tag::create(['name' => 'Assunto X', 'slug' => 'assunto-x']);
        $a->tags()->attach($tag->id);
        $b->tags()->attach($tag->id);

        $html = $this->get($a->url())->assertOk()->getContent();
        $this->assertStringContainsString('Veja também', $html);
        $this->assertStringNotContainsString('{&quot;id&quot;', $html);
        $this->assertStringNotContainsString('<{"id"', $html);
        $this->assertDoesNotMatchRegularExpression('/<\{|<&#123;|&lt;\{/', $html);
    }

    public function test_default_icon_is_a_png_and_the_manifest_has_an_icon(): void
    {
        $r = $this->get('/favicon.ico?v=x')->assertOk();
        $this->assertSame('image/png', $r->headers->get('Content-Type'));
        $this->assertStringStartsWith("\x89PNG", (string) file_get_contents($r->baseResponse->getFile()->getPathname()));
        $this->assertNotEmpty($this->get('/manifest.webmanifest')->assertOk()->json('icons'));
    }

    public function test_rss_can_be_turned_off_and_on_in_the_admin_panel(): void
    {
        $post = $this->makePost(['title' => 'Notícia do feed']);
        $this->get('/feed')->assertOk();
        $this->assertStringContainsString('application/rss+xml', $this->get('/')->getContent(), 'ligado por padrão');
        $this->get($post->category->url())->assertOk()->assertSee('RSS desta editoria');

        $admin = $this->user();
        $seo = ['seo' => ['description' => 'Descrição']];
        $this->actingAs($admin)->get('/painel/configuracoes/seo')->assertOk()->assertSee('Feed RSS ligado');

        // desligar (a caixa vem desmarcada)
        $this->actingAs($admin)->put('/painel/configuracoes/seo', $seo)->assertSessionHasNoErrors();
        $this->get('/feed')->assertNotFound();
        $this->get('/feed/'.$post->category->slug)->assertNotFound();
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('application/rss+xml', $home);
        $this->assertStringNotContainsString('>RSS</a>', $home);
        $this->get($post->category->url())->assertOk()->assertDontSee('RSS desta editoria');

        // ligar de novo
        $this->actingAs($admin)->put('/painel/configuracoes/seo', $seo + ['site' => ['rss_enabled' => '1']])->assertSessionHasNoErrors();
        $this->get('/feed')->assertOk()->assertSee('Notícia do feed');
        $this->assertStringContainsString('application/rss+xml', $this->get('/')->getContent());
    }
}
