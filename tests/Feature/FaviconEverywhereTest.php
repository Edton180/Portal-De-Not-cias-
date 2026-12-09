<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Services\UpdateService;
use App\Support\Settings;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class FaviconEverywhereTest extends TestCase
{
    use RefreshDatabase;

    private function href(string $html): string
    {
        preg_match('#<link rel="icon" href="([^"]+)"#', $html, $m);

        return $m[1] ?? '';
    }

    public function test_every_public_page_uses_the_current_favicon_address(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.favicon' => 'media/novo-icone.png', 'radio.enabled' => true, 'radio.stream' => 'https://exemplo.com/live']);
        $v = substr(md5('media/novo-icone.png'), 0, 8);

        foreach (['/', '/radio', '/radio/janela', '/entrar', '/pagina-que-nao-existe'] as $url) {
            $html = $this->get($url)->getContent();
            $this->assertStringContainsString('?v='.$v, $this->href($html), 'favicon desatualizado em '.$url);
        }
    }

    public function test_error_views_use_the_versioned_favicon(): void
    {
        Settings::set(['site.favicon' => 'media/novo-icone.png']);
        $v = substr(md5('media/novo-icone.png'), 0, 8);
        foreach (['403', '419', '429', '500', '503'] as $code) {
            $html = view('errors.'.$code, ['exception' => new HttpException((int) $code)])->render();
            $this->assertStringContainsString('?v='.$v, $this->href($html), 'erro '.$code);
        }
    }

    public function test_favicon_redirect_is_not_cached_for_long(): void
    {
        Settings::set(['site.favicon' => 'media/novo-icone.png']);
        $cc = $this->get('/favicon.ico')->headers->get('Cache-Control');
        $this->assertStringContainsString('max-age=300', (string) $cc);
    }

    /** Regra do projeto: atualizar o sistema nunca pode apagar nem trocar dados do site. */
    public function test_update_steps_keep_favicon_settings_news_and_uploads(): void
    {
        $this->seed(DemoSeeder::class);
        Settings::set(['site.favicon' => 'media/meu-icone.png', 'site.name' => 'Meu Portal']);
        $posts = Post::count();
        $this->assertGreaterThan(0, $posts);
        $upload = public_path('uploads/marca/teste-atualizacao.txt');
        @mkdir(dirname($upload), 0777, true);
        file_put_contents($upload, 'x');

        // o que o atualizador roda no meio: banco (migrações pendentes) e limpeza de cache
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('optimize:clear');
        Settings::flush();

        $this->assertSame('media/meu-icone.png', setting('site.favicon'));
        $this->assertSame('Meu Portal', setting('site.name'));
        $this->assertSame($posts, Post::count());
        $this->assertFileExists($upload);
        @unlink($upload);

        $service = app(UpdateService::class);
        foreach (['.env', 'storage/app/x', 'public/uploads/marca/logo.png', 'public/storage/a.png'] as $path) {
            $this->assertTrue($service->isProtected($path), $path.' deveria ser protegido');
        }
    }
}
