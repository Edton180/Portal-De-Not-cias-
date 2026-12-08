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
use App\Support\CreditTag;
use App\Support\Settings;
use Database\Seeders\DemoSeeder;
use Tests\TestCase;

class CoverCreditTest extends TestCase
{
    public function test_credit_sits_over_the_photo_by_default(): void
    {
        $this->seed(DemoSeeder::class);
        $post = $this->makePost(['cover_path' => 'demo/capa.jpg', 'cover_credit' => 'Agência Brasil']);

        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('<span class="etq etq-bl">Agência Brasil</span>', $html);
        $this->assertStringNotContainsString('— Foto: Agência Brasil', $html);
    }

    public function test_credit_can_go_to_any_position_or_below_as_caption(): void
    {
        $this->seed(DemoSeeder::class);
        foreach (['tl', 'tc', 'tr', 'ml', 'c', 'mr', 'bc', 'br', 'band'] as $pos) {
            $post = $this->makePost(['cover_path' => 'demo/capa.jpg', 'cover_credit' => 'Divulgação', 'cover_credit_position' => $pos]);
            $this->assertStringContainsString('<span class="etq etq-'.$pos.'">Divulgação</span>', $this->get($post->url())->getContent());
        }
        $legenda = $this->makePost(['cover_path' => 'demo/capa.jpg', 'cover_credit' => 'Globo', 'cover_credit_position' => 'below']);
        $this->assertStringContainsString('— Foto: Globo', $this->get($legenda->url())->getContent());
        $antigo = $this->makePost(['cover_path' => 'demo/capa.jpg', 'cover_credit' => 'Reprodução', 'cover_credit_position' => 'left']);
        $this->assertStringContainsString('etq etq-tl', $this->get($antigo->url())->getContent());
    }

    public function test_body_photos_get_the_tag_over_the_image_and_keep_the_caption(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.etiqueta_posicao' => 'band']);
        $post = $this->makePost(['body' => '<p>Texto</p><figure data-credito="Foto: Globo"><img src="/uploads/x.jpg" alt=""><figcaption>Legenda da foto</figcaption></figure><figure data-credito="Reprodução" data-credito-pos="tr"><img src="/uploads/y.jpg" alt=""></figure>']);

        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('<span class="foto-etq"><img src="/uploads/x.jpg" alt=""><span class="etq etq-band">Foto: Globo</span></span><figcaption>Legenda da foto</figcaption>', $html);
        $this->assertStringContainsString('<span class="etq etq-tr">Reprodução</span>', $html);
    }

    public function test_editor_can_choose_the_corner_when_saving(): void
    {
        $this->seed(DemoSeeder::class);
        $post = $this->makePost(['cover_path' => 'demo/capa.jpg']);

        $this->actingAs($this->user(Role::Editor))
            ->get(route('admin.posts.edit', $post))->assertOk()
            ->assertSee('name="cover_credit_position"', false);
    }

    public function test_brand_watermark_is_drawn_over_the_photo_in_the_chosen_corner(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.marca_foto' => 'marca/logo.png', 'site.marca_foto_posicao' => 'top-right', 'site.marca_foto_tamanho' => 30]);
        $post = $this->makePost(['cover_path' => 'demo/capa.jpg']);

        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('class="marca-foto marca-top-right"', $html);
        $this->assertStringContainsString('width:30%', $html);
    }

    public function test_no_watermark_when_position_is_none(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.marca_foto' => 'marca/logo.png', 'site.marca_foto_posicao' => 'none']);
        $post = $this->makePost(['cover_path' => 'demo/capa.jpg']);

        $this->assertStringNotContainsString('marca-foto', $this->get($post->url())->assertOk()->getContent());
    }

    public function test_credit_presets_are_created_and_offered_in_the_post_form(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs($this->user(Role::SuperAdmin))
            ->put('/painel/configuracoes/marca', ['creditos_prontos' => "Reprodução\nFoto: Portal HS\n\n<b>Imagem: TV</b>"])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Reprodução', 'Foto: Portal HS', 'Imagem: TV'], CreditTag::presets());

        $this->actingAs($this->user(Role::Editor))->get('/painel/noticias/create')->assertOk()
            ->assertSee('<option value="Foto: Portal HS">', false)
            ->assertSee('data-credit-presets=', false);
    }

    public function test_body_photo_credit_saved_from_the_editor_keeps_its_position(): void
    {
        $this->seed(DemoSeeder::class);
        $post = $this->makePost();
        $this->actingAs($this->user(Role::Editor))->put(route('admin.posts.update', $post), [
            'title' => $post->title, 'category_id' => $post->category_id, 'type' => 'news', 'action' => 'publish',
            'body' => '<p>Texto</p><figure data-credito="Foto: Portal HS" data-credito-pos="br"><img src="/uploads/x.jpg" alt=""></figure>',
        ])->assertSessionHasNoErrors();

        $this->assertStringContainsString('data-credito-pos="br"', $post->fresh()->body);
        $this->assertStringContainsString('<span class="etq etq-br">Foto: Portal HS</span>', $this->get($post->fresh()->url())->getContent());
    }
}
