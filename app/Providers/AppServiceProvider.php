<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Providers;

use App\Models\Post;
use App\Policies\PostPolicy;
use App\Services\AdService;
use App\Services\NewsFeed;
use App\Support\MailConfig;
use App\Support\Theme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Uma instância por requisição: guarda os anúncios já mostrados e as notícias já usadas na página.
        $this->app->scoped(AdService::class);
        $this->app->scoped(NewsFeed::class);
    }

    public function boot(): void
    {
        // Cloudflare / proxy reverso (TRUSTED_PROXIES no .env): IP real do leitor e https corretos
        if ($proxies = config('portal.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', (string) $proxies)));
        }

        // domínio, https e servidor de e-mail definidos no painel pelo super admin
        MailConfig::apply();

        Gate::policy(Post::class, PostPolicy::class);
        Gate::before(fn ($user, string $ability) => str_contains($ability, '.') ? $user->hasPermission($ability) : null);

        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        // @ad('sidebar_top') nas telas do site
        Blade::directive('ad', fn (string $expr) => "<?php echo app(\\App\\Services\\AdService::class)->render({$expr}); ?>");

        // Telas próprias do tema ativo (resources/themes/<tema>/views) têm prioridade sobre as originais.
        try {
            $path = Theme::viewPath((string) setting('theme.active', 'aurora'));
            if (is_dir($path)) {
                View::prependLocation($path);
            }
        } catch (Throwable) {
            // banco ainda não instalado
        }

        // Página aberta por https: o cookie de sessão só viaja por https, mesmo que o APP_URL do .env esteja com http
        if (! $this->app->runningInConsole() && request()->isSecure()) {
            config(['session.secure' => true]);
        }

        RateLimiter::for('forms', fn (Request $r) => Limit::perMinute(6)->by($r->ip()));
        RateLimiter::for('comments', fn (Request $r) => Limit::perMinute(4)->by($r->ip()));
        // RSS: leitores de feed pedem de tempos em tempos; isto barra robôs e raspagem abusiva sem atrapalhar ninguém
        RateLimiter::for('feed', fn (Request $r) => [Limit::perMinute(30)->by('feed:'.$r->ip()), Limit::perHour(300)->by('feed-h:'.$r->ip())]);
    }
}
