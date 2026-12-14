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
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Services\AdService;
use App\Services\MediaService;
use App\Support\HtmlSanitizer;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MediaAndVideoTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach (Media::all() as $m) {
            app(MediaService::class)->delete($m);
        }
        parent::tearDown();
    }

    // ------------------------------------------------------------------ fotos

    public function test_vertical_and_panoramic_photos_keep_their_shape(): void
    {
        $service = app(MediaService::class);
        $tall = $service->store(UploadedFile::fake()->image('em-pe.jpg', 1080, 3840));
        $wide = $service->store(UploadedFile::fake()->image('panoramica.png', 6000, 1000));
        $small = $service->store(UploadedFile::fake()->image('pequena.jpg', 320, 240));

        // reduzida pelo lado maior, proporção mantida, nada cortado
        $this->assertSame([675, 2400], [$tall->width, $tall->height]);
        $this->assertSame([2400, 400], [$wide->width, $wide->height]);
        $this->assertSame([320, 240], [$small->width, $small->height]);
    }

    public function test_bmp_photo_is_accepted_and_converted(): void
    {
        $img = imagecreatetruecolor(300, 500);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 30, 30));
        $path = tempnam(sys_get_temp_dir(), 'bmp').'.bmp';
        imagebmp($img, $path);

        $media = app(MediaService::class)->store(new UploadedFile($path, 'foto.bmp', 'image/bmp', null, true));

        $this->assertStringEndsWith('.jpg', $media->path);
        $this->assertSame([300, 500], [$media->width, $media->height]);
        @unlink($path);
    }

    public function test_every_photo_field_accepts_any_photo_format(): void
    {
        $this->actingAs($this->user(Role::Editor))->post('/painel/noticias', $this->payload(['cover' => UploadedFile::fake()->image('capa.webp', 800, 1200)]))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $this->assertNotNull($post->cover_path);
        $html = $this->get($post->url())->assertOk()->getContent();
        // capa inteira dentro da moldura, com o fundo desfocado
        $this->assertStringContainsString('class="photo-frame"', $html);
    }

    public function test_cards_show_whole_photo_with_blurred_background(): void
    {
        $post = $this->makePost(['title' => 'Foto em pé na capa', 'cover_path' => 'demo/qualquer.jpg']);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString("style=\"--bg:url('", $html);
        $this->assertNotNull($post);
    }

    // ------------------------------------------------------------------ vídeo no texto

    public function test_video_upload_goes_to_library_and_into_the_text(): void
    {
        $editor = $this->user(Role::Editor);
        $file = UploadedFile::fake()->createWithContent('reportagem.mp4', $this->tinyMp4());
        $json = $this->actingAs($editor)->postJson('/painel/midia', ['files' => [$file]])->assertOk()->json();
        $this->assertSame('video', $json['type']);
        $this->assertStringEndsWith('.mp4', $json['path']);

        $this->actingAs($editor)->getJson('/painel/midia?json=1&tipo=video')->assertOk()->assertJsonCount(1);
        $this->actingAs($editor)->getJson('/painel/midia?json=1&tipo=imagem')->assertOk()->assertJsonCount(0);

        $clean = HtmlSanitizer::clean('<p>Texto</p><figure class="video-file"><video src="'.$json['url'].'" autoplay onplay="x()"></video></figure><video src="https://outro-site.com/v.mp4"></video>');
        $this->assertStringContainsString('<video src="'.$json['url'].'" controls="" playsinline="" preload="metadata"></video>', $clean);
        $this->assertStringNotContainsString('autoplay', $clean);
        $this->assertStringNotContainsString('outro-site.com', $clean);

        // foto em campo de foto: vídeo é recusado
        $this->expectException(\RuntimeException::class);
        app(MediaService::class)->store(UploadedFile::fake()->createWithContent('x.mp4', $this->tinyMp4()));
    }

    // ------------------------------------------------------------------ vídeo das redes

    public function test_social_video_opens_on_the_network(): void
    {
        $body = '<p>Primeiro parágrafo.</p>'
            .'<figure class="embed" data-embed-url="https://www.instagram.com/reel/ABC123/" data-embed-mode="link" data-embed-format="auto"><figcaption>Prefeito leva idosos a Salinas</figcaption></figure>'
            .'<figure class="embed" data-embed-url="https://youtu.be/dQw4w9WgXcQ" data-embed-mode="link" data-embed-format="horizontal"></figure>'
            .'<figure class="embed" data-embed-url="https://youtu.be/dQw4w9WgXcQ" data-embed-mode="site"></figure>'
            .'<figure class="embed" data-embed-url="https://youtu.be/dQw4w9WgXcQ" data-embed-mode="hack" data-embed-thumb="javascript:alert(1)"></figure>';
        $clean = HtmlSanitizer::clean($body);
        $this->assertStringNotContainsString('hack', $clean);
        $this->assertStringNotContainsString('javascript', $clean);

        $post = $this->makePost(['body' => $clean, 'cover_path' => 'demo/capa.jpg']);
        $html = $this->get($post->url())->assertOk()->getContent();

        // Instagram: cartão em pé, abrindo no Instagram, com a capa da matéria como imagem
        $this->assertMatchesRegularExpression('#<a class="social-video social-video-instagram is-vertical" href="https://www.instagram.com/reel/ABC123/" target="_blank"#', $html);
        $this->assertStringContainsString('Assistir no Instagram', $html);
        // YouTube: imagem do próprio vídeo
        $this->assertStringContainsString('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $html);
        // modo "tocar no site" continua com o player
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);
    }

    public function test_video_story_can_link_out_and_gets_cover_from_video(): void
    {
        Http::fake([
            'www.tiktok.com/oembed*' => Http::response(['thumbnail_url' => 'https://p16.tiktokcdn.test/capa.jpg']),
            'p16.tiktokcdn.test/*' => Http::response($this->jpeg(720, 1280)),
            '*' => Http::response('', 404),
        ]);
        $editor = $this->user(Role::Editor);
        $this->actingAs($editor)->post('/painel/noticias', $this->payload([
            'title' => 'Matéria de vídeo do TikTok',
            'video_url' => 'https://www.tiktok.com/@meuportal/video/7300000000000000000',
            'video_link_out' => '1',
        ]))->assertSessionHasNoErrors();

        $post = Post::where('title', 'Matéria de vídeo do TikTok')->firstOrFail();
        $this->assertTrue($post->video_link_out);
        $this->assertNotNull($post->cover_path, 'a imagem do vídeo vira a capa');

        $html = $this->get($post->url())->assertOk()->getContent();
        $this->assertStringContainsString('social-video social-video-tiktok is-vertical', $html);
        $this->assertStringNotContainsString('tiktok.com/embed.js', $html);
    }

    // ------------------------------------------------------------------ anúncios

    public function test_video_ad_and_several_ads_inside_the_text(): void
    {
        $owner = $this->user(Role::Admin);
        $this->actingAs($owner)->post('/painel/anuncios', [
            'name' => 'Loja X em vídeo', 'position' => 'article_inside', 'type' => 'video', 'device' => 'all', 'weight' => 1, 'is_active' => '1',
            'video' => UploadedFile::fake()->createWithContent('loja.mp4', $this->tinyMp4()), 'link_url' => 'https://lojax.test', 'new_tab' => '1',
        ])->assertSessionHasNoErrors();
        $ad = Ad::where('name', 'Loja X em vídeo')->firstOrFail();
        $this->assertNotNull($ad->video_path);

        Ad::create(['name' => 'Banner 2', 'position' => 'article_inside', 'type' => 'html', 'html' => '<div class="banner-dois">B2</div>', 'device' => 'all', 'weight' => 1, 'is_active' => true]);
        Settings::set(['ads.inside_list' => '1, 3']);
        app()->forgetInstance(AdService::class);

        $post = $this->makePost(['body' => '<p>Um.</p><p>Dois.</p><p>Três.</p><p>Quatro.</p>']);
        $html = $this->get($post->url())->assertOk()->getContent();

        $this->assertStringContainsString('muted autoplay loop playsinline', $html);
        $this->assertStringContainsString('class="ad-video"', $html);
        $this->assertStringContainsString('banner-dois', $html);
        // dois espaços, dois anúncios diferentes, nas posições escolhidas
        $this->assertSame(2, substr_count($html, 'ad--article_inside'));
    }

    // ------------------------------------------------------------------ apoio

    /** @param array<string, mixed> $over */
    private function payload(array $over = []): array
    {
        return $over + [
            'title' => 'Matéria com foto', 'category_id' => Category::first()->id, 'type' => 'news',
            'body' => '<p>Texto da matéria.</p>', 'action' => 'publish', 'allow_comments' => '1',
        ];
    }

    private function tinyMp4(): string
    {
        // cabeçalho "ftyp" de um MP4 válido para a identificação do tipo de arquivo
        return "\x00\x00\x00\x20ftypisom\x00\x00\x02\x00isomiso2avc1mp41".str_repeat("\x00", 64);
    }

    private function jpeg(int $w, int $h): string
    {
        $img = imagecreatetruecolor($w, $h);
        ob_start();
        imagejpeg($img);

        return (string) ob_get_clean();
    }
}
