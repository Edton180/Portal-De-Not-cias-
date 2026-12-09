<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Support\MailConfig;
use App\Support\Settings;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class FaviconDominioTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        @mkdir(public_path('uploads/marca'), 0775, true);
        $this->file = public_path('uploads/marca/teste-favicon-dominio.png');
        file_put_contents($this->file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='));
        Settings::set(['site.favicon' => 'marca/teste-favicon-dominio.png']);
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    public function test_the_icon_link_is_relative_even_when_the_configured_domain_is_another_one(): void
    {
        URL::forceRootUrl('https://outro-dominio.com.br');
        $html = $this->get('/')->getContent();
        preg_match('#<link rel="icon" href="([^"]+)"#', $html, $m);
        $this->assertStringStartsWith('/favicon.ico?v=', $m[1] ?? '');
        $this->assertStringNotContainsString('outro-dominio', $m[1]);
    }

    public function test_favicon_is_served_directly_as_an_image_without_redirect(): void
    {
        $r = $this->get('/favicon.ico?v=1');
        $r->assertOk();
        $this->assertSame('image/png', $r->headers->get('Content-Type'));
        $this->assertNull($r->headers->get('Location'));
    }

    public function test_missing_icon_file_falls_back_to_the_default_instead_of_breaking(): void
    {
        Settings::set(['site.favicon' => 'marca/nao-existe.png']);
        $this->get('/favicon.ico')->assertOk();
    }

    public function test_manifest_icon_is_relative(): void
    {
        URL::forceRootUrl('https://outro-dominio.com.br');
        $src = $this->getJson('/manifest.webmanifest')->json('icons.0.src');
        $this->assertStringStartsWith('/favicon.ico?v=', $src);
    }

    public function test_logo_and_icon_in_use_cannot_be_deleted_from_the_library(): void
    {
        $admin = $this->user();
        $media = Media::create(['user_id' => $admin->id, 'path' => 'marca/teste-favicon-dominio.png', 'mime' => 'image/png', 'size' => 10]);
        $this->actingAs($admin)->delete(route('admin.media.destroy', $media))->assertSessionHas('error');
        $this->assertDatabaseHas('media', ['id' => $media->id]);
        $this->assertFileExists($this->file);
    }

    public function test_css_js_and_images_come_from_the_same_address_as_the_page_even_with_another_site_url(): void
    {
        Settings::set(['site.url' => 'https://dominio-antigo.example.com']);
        URL::forceRootUrl('https://dominio-antigo.example.com');
        MailConfig::apply();
        $html = $this->get('/')->getContent();
        preg_match_all('#(?:href|src)="([^"]*/(?:css|js)/[^"]+)"#', $html, $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $url) {
            $this->assertStringNotContainsString('dominio-antigo', $url);
        }
    }
}
