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
use App\Mail\SimpleMail;
use App\Models\Ad;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Notifications\ResetPasswordNotification;
use App\Support\MailConfig;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MigrationAndMailTest extends TestCase
{
    public function test_wordpress_import_keeps_original_dates(): void
    {
        $admin = $this->user();
        $file = new UploadedFile(base_path('tests/fixtures/wordpress.xml'), 'export.xml', 'text/xml', null, true);
        $this->actingAs($admin)->post('/painel/importar', ['source' => 'wordpress', 'file' => $file, 'status' => 'published'])->assertSessionHas('success');

        $post = Post::where('slug', 'enchente-de-2019')->firstOrFail();
        $this->assertSame('2019-03-15 08:30', $post->published_at->timezone(config('app.timezone'))->format('Y-m-d H:i'));
        $this->assertSame('Cidades', $post->category->name);
        $this->assertSame(['Chuvas'], $post->tags->pluck('name')->all());
        $this->assertStringContainsString('<p>Primeiro parágrafo', $post->body);
        $this->assertStringNotContainsString('[caption', $post->body);
        $this->assertSame('https://sitesantigo.example/wp-content/uploads/2019/03/enchente.jpg', $post->cover_path);
        $this->assertFalse($post->show_updated);
        $this->assertNull($post->displayModifiedAt());
        $this->assertSame(1, Post::count());

        // importar de novo não duplica
        $this->actingAs($admin)->post('/painel/importar', ['source' => 'wordpress', 'file' => $file, 'status' => 'published']);
        $this->assertSame(1, Post::count());
        $this->get($post->url())->assertOk()->assertDontSee('Atualizado em');
    }

    public function test_csv_import_with_brazilian_dates(): void
    {
        $csv = "titulo;texto;editoria;data_publicacao;video\nPonte é inaugurada;Texto da ponte;Obras;31/05/2018 14:30;https://youtu.be/aqz-KE-bpKQ\n;sem título;;;\n";
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $csv);
        $this->actingAs($this->user())->post('/painel/importar', ['source' => 'csv', 'file' => new UploadedFile($path, 'materias.csv', 'text/csv', null, true), 'status' => 'published']);
        $post = Post::where('title', 'Ponte é inaugurada')->firstOrFail();
        $this->assertSame('31/05/2018 14:30', $post->published_at->timezone(config('app.timezone'))->format('d/m/Y H:i'));
        $this->assertSame('video', $post->type->value);
        $this->assertStringContainsString('i.ytimg.com/vi/aqz-KE-bpKQ', (string) $post->coverUrl());
        $this->get($post->url())->assertOk()->assertSee('"@type":"VideoObject"', false);
    }

    public function test_editor_can_hide_or_set_update_date(): void
    {
        $editor = $this->user(Role::Editor);
        $post = $this->makePost(['published_at' => now()->subWeek(), 'user_id' => $editor->id]);
        $base = ['type' => 'news', 'title' => 'Editada', 'category_id' => $post->category_id, 'body' => '<p>x</p>', 'action' => 'publish'];

        // editar sem mostrar que houve edição
        $this->actingAs($editor)->put('/painel/noticias/'.$post->id, $base + ['show_updated' => 0, 'modified_mode' => 'now']);
        $post->refresh();
        $this->assertNull($post->displayModifiedAt());
        $this->assertSame(now()->subWeek()->format('Y-m-d'), $post->published_at->format('Y-m-d'));
        $this->get($post->url())->assertDontSee('Atualizado em');

        // mostrar com data específica
        $this->actingAs($editor)->put('/painel/noticias/'.$post->id, $base + ['show_updated' => 1, 'modified_mode' => 'custom', 'modified_at' => now()->subDays(2)->format('Y-m-d\T10:15')]);
        $post->refresh();
        $this->assertSame('10:15', $post->displayModifiedAt()->timezone(config('app.timezone'))->format('H:i'));
        $this->get($post->url())->assertSee('Atualizado em');

        // publicar com data antiga (migração)
        $this->actingAs($editor)->post('/painel/noticias', array_merge($base, ['title' => 'Antiga', 'published_at' => '2015-02-10T09:00']));
        $this->assertSame('2015-02-10', Post::where('title', 'Antiga')->first()->published_at->timezone(config('app.timezone'))->format('Y-m-d'));
    }

    public function test_login_alert_and_password_reset_emails(): void
    {
        Mail::fake();
        $u = $this->user(Role::Editor, ['email' => 'editor@example.com']);
        $this->post('/entrar', ['email' => 'editor@example.com', 'password' => 'senha12345'])->assertRedirect('/painel');
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('editor@example.com') && str_contains($m->subjectLine, 'Novo acesso'));

        Notification::fake();
        $this->post('/sair');
        $this->post('/esqueci-a-senha', ['email' => 'editor@example.com'])->assertSessionHas('status');
        Notification::assertSentTo($u, ResetPasswordNotification::class);
    }

    public function test_custom_contact_form_fields(): void
    {
        Mail::fake();
        Settings::set(['contact.subjects' => "Anuncie\nOutros", 'contact.fields' => [['key' => 'fcidade', 'label' => 'Cidade', 'type' => 'select', 'required' => true, 'options' => 'Tucuruí; Belém']], 'site.email' => 'redacao@example.com']);
        $this->get('/contato')->assertSee('Cidade')->assertSee('Tucuruí');
        $this->post('/contato', ['name' => 'A', 'email' => 'a@example.com', 'subject' => 'Anuncie', 'message' => 'Quero anunciar', 'accept' => 1])->assertSessionHasErrors('extra.fcidade');
        $this->post('/contato', ['name' => 'A', 'email' => 'a@example.com', 'subject' => 'Anuncie', 'message' => 'Quero anunciar', 'accept' => 1, 'extra' => ['fcidade' => 'Belém']])->assertSessionHasNoErrors();
        $this->assertSame(['Cidade' => 'Belém'], ContactMessage::first()->extra);
        Mail::assertSent(SimpleMail::class, fn ($m) => $m->hasTo('redacao@example.com'));
    }

    public function test_domain_and_mail_settings_only_superadmin(): void
    {
        $this->actingAs($this->user(Role::Admin))->get('/painel/configuracoes/dominio')->assertOk(); // tela abre, mas salvar é do super admin
        $this->actingAs($this->user(Role::Admin))->put('/painel/configuracoes/dominio', ['mail' => ['mailer' => 'log']])->assertForbidden();
        $this->actingAs($this->user())->put('/painel/configuracoes/dominio', ['site' => ['url' => 'https://www.meusite.com.br'], 'mail' => ['mailer' => 'smtp', 'host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => 'tls', 'username' => 'x@gmail.com', 'password' => 'senha-de-app']])->assertSessionHasNoErrors();
        Settings::flush();
        $this->assertSame('https://www.meusite.com.br', setting('site.url'));
        $this->assertNotSame('senha-de-app', setting('mail.password'));
        $this->assertSame('senha-de-app', MailConfig::password());
    }

    public function test_ad_only_on_selected_post_and_article_carousel(): void
    {
        @mkdir(public_path('uploads/banners'), 0755, true);
        file_put_contents(public_path('uploads/banners/t.gif'), base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
        $a = $this->makePost();
        $b = $this->makePost();
        $ads = collect([1, 2, 3])->map(fn ($i) => Ad::create(['name' => "C$i", 'position' => 'article_carousel', 'type' => 'image', 'image_path' => 'banners/t.gif', 'link_url' => 'https://anunciante.example/'.$i]));
        $only = Ad::create(['name' => 'Só A', 'position' => 'article_after', 'type' => 'image', 'image_path' => 'banners/t.gif', 'link_url' => 'https://x.example', 'post_ids' => [$a->id]]);

        $html = $this->get($a->url())->getContent();
        $this->assertStringContainsString('data-ad-carousel', $html);
        foreach ($ads as $ad) {
            $this->assertStringContainsString(route('ads.click', $ad), $html); // cada slide leva ao anunciante
        }
        $this->assertStringContainsString('data-ad="'.$only->id.'"', $html);
        $this->assertStringNotContainsString('data-ad="'.$only->id.'"', $this->get($b->url())->getContent());
    }
}
