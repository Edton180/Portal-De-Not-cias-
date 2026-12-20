<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use App\Http\Middleware\CanonicalDomain;
use App\Http\Middleware\CheckInstallation;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;

// Primeira execução sem .env: cria a partir do .env.example com uma APP_KEY nova, para o instalador abrir.
(static function (): void {
    $base = dirname(__DIR__);
    $env = $base.'/.env';
    if (! is_file($env) && is_file($base.'/.env.example') && is_writable($base) && getenv('APP_ENV') !== 'testing') {
        $content = (string) file_get_contents($base.'/.env.example');
        $content = (string) preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $content);
        file_put_contents($env, $content);
    }
})();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Atrás de Cloudflare, Nginx, LiteSpeed ou balanceador o servidor enxerga http mesmo com https no navegador.
        // Por padrão só se confia no aviso de protocolo/porta (não dá para falsificar o IP e burlar limites de tentativa).
        // Se houver proxy próprio e você quiser o IP real do visitante: TRUSTED_PROXIES=* (ou a lista de IPs) no .env.
        $proxies = trim((string) env('TRUSTED_PROXIES', ''));
        $middleware->trustProxies(
            at: $proxies === '' ? '*' : ($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies))),
            headers: $proxies === '' ? SymfonyRequest::HEADER_X_FORWARDED_PROTO | SymfonyRequest::HEADER_X_FORWARDED_PORT : SymfonyRequest::HEADER_X_FORWARDED_FOR | SymfonyRequest::HEADER_X_FORWARDED_HOST | SymfonyRequest::HEADER_X_FORWARDED_PORT | SymfonyRequest::HEADER_X_FORWARDED_PROTO,
        );
        $middleware->web(append: [
            CanonicalDomain::class,
            CheckInstallation::class,
            SecurityHeaders::class,
        ]);
        $middleware->alias([
            'staff' => EnsureStaff::class,
            'can.do' => EnsurePermission::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'db_password']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());
        // arquivo maior que o limite do PHP (post_max_size): volta para a tela com uma explicação
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $msg = 'O arquivo enviado passa do limite deste servidor ('.ini_get('post_max_size').'). Aumente upload_max_filesize e post_max_size no PHP (cPanel: Selecionar versão do PHP › Opções) ou envie um arquivo menor.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 413);
            }

            return redirect()->to(url()->previous() ?: '/')->with('error', $msg)->withErrors(['upload' => $msg]);
        });
    })->create();
