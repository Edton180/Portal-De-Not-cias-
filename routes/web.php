<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\Site;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Instalador (abre sozinho enquanto o portal não está instalado)
|--------------------------------------------------------------------------
*/
Route::get('install', [InstallController::class, 'show'])->name('install.show');
Route::post('install', [InstallController::class, 'store'])->name('install.store');

/*
|--------------------------------------------------------------------------
| Acesso da redação
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('entrar', [LoginController::class, 'show'])->name('login');
    Route::post('entrar', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('entrar/verificacao', [LoginController::class, 'desafio'])->name('login.2fa');
    Route::post('entrar/verificacao', [LoginController::class, 'verificar'])->middleware('throttle:10,1')->name('login.2fa.attempt');
    Route::get('esqueci-a-senha', [PasswordController::class, 'request'])->name('password.request');
    Route::post('esqueci-a-senha', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('redefinir-senha/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('redefinir-senha', [PasswordController::class, 'update'])->name('password.update');
});
Route::post('sair', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Painel administrativo
|--------------------------------------------------------------------------
*/
Route::prefix('painel')->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    Route::get('manual', [Admin\ManualController::class, 'index'])->name('manual.index');
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('perfil', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('perfil', [Admin\ProfileController::class, 'update'])->name('profile.update');
    Route::post('perfil/2fa/ativar', [Admin\TwoFactorController::class, 'ativar'])->middleware('throttle:10,1')->name('profile.2fa.ativar');
    Route::post('perfil/2fa/confirmar', [Admin\TwoFactorController::class, 'confirmar'])->middleware('throttle:10,1')->name('profile.2fa.confirmar');
    Route::post('perfil/2fa/codigos', [Admin\TwoFactorController::class, 'codigos'])->middleware('throttle:5,1')->name('profile.2fa.codigos');
    Route::post('perfil/2fa/desativar', [Admin\TwoFactorController::class, 'desativar'])->middleware('throttle:5,1')->name('profile.2fa.desativar');

    // Notícias: quem escreve vê as próprias; editores veem todas (regras em PostPolicy).
    Route::middleware('can.do:posts.create|posts.edit_all')->group(function () {
        Route::post('noticias/acao-em-lote', [Admin\PostController::class, 'bulk'])->name('posts.bulk');
        Route::post('noticias/{post}/duplicar', [Admin\PostController::class, 'duplicate'])->name('posts.duplicate');
        Route::post('noticias/{post}/revisoes/{revision}/restaurar', [Admin\PostController::class, 'restoreRevision'])->name('posts.revisions.restore');
        Route::post('noticias/{post}/ao-vivo', [Admin\LiveUpdateController::class, 'store'])->name('posts.live.store');
        // Pré-visualização (Passos A e B): entrada própria do painel (redireciona
        // para a página pública) e renderização ao vivo a partir do formulário.
        Route::get('noticias/{post}/previa', [Admin\PostController::class, 'preview'])->name('posts.preview');
        Route::post('noticias/preview', [Admin\PostController::class, 'renderPreview'])->name('posts.preview.live');
        Route::post('noticias/{post}/preview', [Admin\PostController::class, 'renderPreview'])->name('posts.preview.live.existing');
        Route::delete('ao-vivo/{liveUpdate}', [Admin\LiveUpdateController::class, 'destroy'])->name('live.destroy');
        Route::post('ao-vivo/{liveUpdate}/fixar', [Admin\LiveUpdateController::class, 'pin'])->name('live.pin');
        Route::resource('noticias', Admin\PostController::class)->except('show')->parameters(['noticias' => 'post'])->names('posts');
    });

    Route::middleware('can.do:media.manage|posts.create')->group(function () {
        Route::get('midia', [Admin\MediaController::class, 'index'])->name('media.index');
        Route::post('midia', [Admin\MediaController::class, 'store'])->name('media.store');
        Route::put('midia/{media}', [Admin\MediaController::class, 'update'])->name('media.update');
        Route::post('midia/excluir-por-url', [Admin\MediaController::class, 'destroyByUrl'])->middleware('throttle:60,1')->name('media.destroy_url');
        Route::delete('midia/{media}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');
    });

    Route::middleware('can.do:system.manage')->prefix('importar/envio')->name('import.upload.')->group(function () {
        Route::post('iniciar', [Admin\ImportUploadController::class, 'start'])->middleware('throttle:30,1')->name('start');
        Route::post('{id}', [Admin\ImportUploadController::class, 'chunk'])->where('id', '[0-9a-f]{16}')->name('chunk');
        Route::post('{id}/concluir', [Admin\ImportUploadController::class, 'finish'])->where('id', '[0-9a-f]{16}')->middleware('throttle:30,1')->name('finish');
        Route::delete('{id}', [Admin\ImportUploadController::class, 'discard'])->where('id', '[0-9a-f]{16}')->name('discard');
    });

    Route::middleware('can.do:system.manage')->prefix('fotos-duplicadas')->name('fotos.')->group(function () {
        Route::get('/', [Admin\FotosDuplicadasController::class, 'index'])->name('index');
        Route::post('iniciar', [Admin\FotosDuplicadasController::class, 'iniciar'])->middleware('throttle:20,1')->name('iniciar');
        Route::post('{rodada}/passo', [Admin\FotosDuplicadasController::class, 'passo'])->where('rodada', '[0-9a-z\-]+')->middleware('throttle:600,1')->name('passo');
        Route::post('{rodada}/desfazer', [Admin\FotosDuplicadasController::class, 'desfazer'])->where('rodada', '[0-9a-z\-]+')->middleware('throttle:10,1')->name('desfazer');
    });

    Route::middleware('can.do:posts.edit_all')->group(function () {
        Route::get('importar', [Admin\ImportController::class, 'index'])->name('import.index');
        Route::post('importar', [Admin\ImportController::class, 'store'])->name('import.store');
        Route::post('importar/backup-sql', [Admin\ImportController::class, 'sqlUpload'])->name('import.sql.upload');
        Route::get('importar/backup-sql/{job}', [Admin\ImportController::class, 'sqlShow'])->where('job', '[0-9a-z\-]+')->name('import.sql.show');
        Route::post('importar/backup-sql/{job}/passo', [Admin\ImportController::class, 'sqlStep'])->where('job', '[0-9a-z\-]+')->middleware('throttle:240,1')->name('import.sql.step');
        Route::delete('importar/backup-sql/{job}', [Admin\ImportController::class, 'sqlDestroy'])->where('job', '[0-9a-z\-]+')->name('import.sql.destroy');
        Route::get('fontes', [Admin\SourceController::class, 'index'])->name('sources.index');
        Route::get('fontes/nova', [Admin\SourceController::class, 'create'])->name('sources.create');
        Route::post('fontes', [Admin\SourceController::class, 'store'])->name('sources.store');
        Route::get('fontes/{source}/editar', [Admin\SourceController::class, 'edit'])->name('sources.edit');
        Route::put('fontes/{source}', [Admin\SourceController::class, 'update'])->name('sources.update');
        Route::delete('fontes/{source}', [Admin\SourceController::class, 'destroy'])->name('sources.destroy');
        Route::get('fontes/{source}/testar', [Admin\SourceController::class, 'test'])->name('sources.test');
        Route::post('fontes/{source}/buscar', [Admin\SourceController::class, 'run'])->middleware('throttle:20,1')->name('sources.run');
        Route::post('fontes/{source}/buscar-passo', [Admin\SourceController::class, 'runStep'])->middleware('throttle:120,1')->name('sources.run.step');
        Route::post('fontes/{source}/ligar', [Admin\SourceController::class, 'toggle'])->name('sources.toggle');
        Route::get('adicionar-em-massa', [Admin\BulkImportController::class, 'index'])->name('bulk.index');
        Route::post('adicionar-em-massa', [Admin\BulkImportController::class, 'store'])->middleware('throttle:10,1')->name('bulk.store');
        Route::post('adicionar-em-massa/um', [Admin\BulkImportController::class, 'one'])->middleware('throttle:120,1')->name('bulk.one');
    });

    Route::middleware('can.do:categories.manage')->group(function () {
        Route::post('editorias/ordem', [Admin\CategoryController::class, 'reorder'])->name('categories.reorder');
        Route::resource('editorias', Admin\CategoryController::class)->except('show')->parameters(['editorias' => 'category'])->names('categories');
    });

    Route::middleware('can.do:radio.manage')->prefix('radio')->name('radio.')->group(function () {
        Route::get('/', [Admin\RadioStudioController::class, 'index'])->name('index');
        Route::post('ao-vivo', [Admin\RadioStudioController::class, 'toggleLive'])->name('live.toggle');
        Route::post('faixas', [Admin\RadioStudioController::class, 'upload'])->name('upload');
        Route::put('faixas/{track}', [Admin\RadioStudioController::class, 'updateTrack'])->name('track.update');
        Route::delete('faixas/{track}', [Admin\RadioStudioController::class, 'destroyTrack'])->name('track.destroy');
        Route::post('listas', [Admin\RadioStudioController::class, 'storePlaylist'])->name('playlist.store');
        Route::put('listas/{playlist}', [Admin\RadioStudioController::class, 'updatePlaylist'])->name('playlist.update');
        Route::delete('listas/{playlist}', [Admin\RadioStudioController::class, 'destroyPlaylist'])->name('playlist.destroy');
    });

    Route::middleware('can.do:posts.edit_all')->prefix('organizar-materias')->name('organizar.')->group(function () {
        Route::get('/', [Admin\OrganizarController::class, 'index'])->name('index');
        Route::post('aplicar', [Admin\OrganizarController::class, 'aplicar'])->name('aplicar');
        Route::post('automatico', [Admin\OrganizarController::class, 'automatico'])->name('auto');
    });

    Route::middleware('can.do:tags.manage')->group(function () {
        Route::get('tags', [Admin\TagController::class, 'index'])->name('tags.index');
        Route::post('tags', [Admin\TagController::class, 'store'])->name('tags.store');
        Route::put('tags/{tag}', [Admin\TagController::class, 'update'])->name('tags.update');
        Route::delete('tags/{tag}', [Admin\TagController::class, 'destroy'])->name('tags.destroy');
    });

    Route::middleware('can.do:comments.moderate')->group(function () {
        Route::get('comentarios', [Admin\CommentController::class, 'index'])->name('comments.index');
        Route::post('comentarios/acao-em-lote', [Admin\CommentController::class, 'bulk'])->name('comments.bulk');
        Route::put('comentarios/{comment}', [Admin\CommentController::class, 'update'])->name('comments.update');
        Route::delete('comentarios/{comment}', [Admin\CommentController::class, 'destroy'])->name('comments.destroy');
    });

    Route::middleware('can.do:pages.manage')->group(function () {
        Route::resource('paginas', Admin\PageController::class)->except('show')->parameters(['paginas' => 'page'])->names('pages');
    });

    Route::middleware('can.do:menus.manage')->group(function () {
        Route::get('menus', [Admin\MenuController::class, 'index'])->name('menus.index');
        Route::post('menus', [Admin\MenuController::class, 'store'])->name('menus.store');
        Route::post('menus/ordem', [Admin\MenuController::class, 'reorder'])->name('menus.reorder');
        Route::put('menus/{menuItem}', [Admin\MenuController::class, 'update'])->name('menus.update');
        Route::delete('menus/{menuItem}', [Admin\MenuController::class, 'destroy'])->name('menus.destroy');
    });

    Route::middleware('can.do:home.manage')->group(function () {
        Route::get('pagina-inicial', [Admin\HomeSectionController::class, 'index'])->name('home.index');
        Route::post('pagina-inicial', [Admin\HomeSectionController::class, 'store'])->name('home.store');
        Route::post('pagina-inicial/ordem', [Admin\HomeSectionController::class, 'reorder'])->name('home.reorder');
        Route::post('pagina-inicial/modelo', [Admin\HomeSectionController::class, 'preset'])->name('home.preset');
        Route::put('pagina-inicial/{section}', [Admin\HomeSectionController::class, 'update'])->name('home.update');
        Route::post('pagina-inicial/{section}/ligar', [Admin\HomeSectionController::class, 'toggle'])->name('home.toggle');
        Route::delete('pagina-inicial/{section}', [Admin\HomeSectionController::class, 'destroy'])->name('home.destroy');
    });

    Route::middleware('can.do:ads.manage')->group(function () {
        Route::get('anuncios/posicoes', [Admin\AdController::class, 'positions'])->name('ads.positions');
        Route::put('anuncios/posicoes', [Admin\AdController::class, 'savePositions'])->name('ads.positions.save');
        Route::get('anuncios/relatorio', [Admin\AdController::class, 'report'])->name('ads.report');
        Route::get('anuncios/relatorio/csv', [Admin\AdController::class, 'reportCsv'])->name('ads.report.csv');
        Route::get('anuncios/relatorio/pdf', [Admin\AdController::class, 'reportPdf'])->name('ads.report.pdf');
        Route::post('anuncios/{ad}/duplicar', [Admin\AdController::class, 'duplicate'])->name('ads.duplicate');
        Route::post('anuncios/{ad}/ligar', [Admin\AdController::class, 'toggle'])->name('ads.toggle');
        Route::resource('anuncios', Admin\AdController::class)->except('show')->parameters(['anuncios' => 'ad'])->names('ads');
        Route::resource('anunciantes', Admin\AdvertiserController::class)->except('show')->parameters(['anunciantes' => 'advertiser'])->names('advertisers');
    });

    Route::middleware('can.do:newsletter.manage')->group(function () {
        Route::get('newsletter', [Admin\NewsletterController::class, 'index'])->name('newsletter.index');
        Route::get('newsletter/csv', [Admin\NewsletterController::class, 'export'])->name('newsletter.export');
        Route::post('newsletter/enviar', [Admin\NewsletterController::class, 'send'])->name('newsletter.send');
        Route::delete('newsletter/{subscriber}', [Admin\NewsletterController::class, 'destroy'])->name('newsletter.destroy');
    });

    Route::middleware('can.do:messages.manage')->group(function () {
        Route::get('mensagens', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('mensagens/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::delete('mensagens/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');
        Route::get('sugestoes', [Admin\TipController::class, 'index'])->name('tips.index');
        Route::get('sugestoes/{tip}', [Admin\TipController::class, 'show'])->name('tips.show');
        Route::put('sugestoes/{tip}', [Admin\TipController::class, 'update'])->name('tips.update');
        Route::get('sugestoes/{tip}/anexo', [Admin\TipController::class, 'download'])->name('tips.download');
        Route::delete('sugestoes/{tip}', [Admin\TipController::class, 'destroy'])->name('tips.destroy');
    });

    Route::middleware('can.do:users.manage')->group(function () {
        Route::resource('usuarios', Admin\UserController::class)->except('show')->parameters(['usuarios' => 'user'])->names('users');
        // acessos de cada perfil: só o super admin escolhe
        Route::put('perfis-de-acesso', [Admin\UserController::class, 'roles'])->middleware('can.do:system.manage')->name('users.roles');
    });

    Route::middleware('can.do:themes.manage')->group(function () {
        Route::get('temas', [Admin\ThemeController::class, 'index'])->name('themes.index');
        Route::post('temas/{theme}/ativar', [Admin\ThemeController::class, 'activate'])->name('themes.activate');
        Route::get('temas/{theme}/personalizar', [Admin\ThemeController::class, 'edit'])->name('themes.edit');
        Route::put('temas/{theme}', [Admin\ThemeController::class, 'update'])->name('themes.update');
        Route::post('temas/{theme}/restaurar', [Admin\ThemeController::class, 'reset'])->name('themes.reset');
    });

    Route::middleware('can.do:settings.manage')->group(function () {
        Route::post('configuracoes/email-teste', [Admin\SettingController::class, 'testMail'])->name('settings.test-mail');
        Route::get('configuracoes/{tab?}', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('configuracoes/{tab}', [Admin\SettingController::class, 'update'])->name('settings.update');
    });

    Route::get('atividades', [Admin\ActivityController::class, 'index'])->middleware('can.do:activity.view')->name('activity.index');

    Route::middleware('can.do:backups.manage')->group(function () {
        Route::get('backups', [Admin\BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [Admin\BackupController::class, 'store'])->middleware('throttle:10,1')->name('backups.store');
        Route::post('backups/agendamento', [Admin\BackupController::class, 'schedule'])->name('backups.schedule');
        // Baixar (leva a chave do sistema e as senhas criptografadas), enviar e restaurar: só o super admin.
        Route::middleware('can.do:system.manage')->group(function () {
            Route::post('backups/enviar', [Admin\BackupController::class, 'upload'])->name('backups.upload');
            Route::get('backups/{file}/baixar', [Admin\BackupController::class, 'download'])->where('file', '[A-Za-z0-9._\-]+')->name('backups.download');
            Route::post('backups/{file}/restaurar', [Admin\BackupController::class, 'restore'])->where('file', '[A-Za-z0-9._\-]+')->middleware('throttle:5,1')->name('backups.restore');
        });
        Route::delete('backups/{file}', [Admin\BackupController::class, 'destroy'])->where('file', '[A-Za-z0-9._\-]+')->name('backups.destroy');
    });

    Route::middleware('can.do:system.manage')->group(function () {
        Route::get('monitoramento', [Admin\MonitorController::class, 'index'])->name('monitor.index');
        Route::get('monitoramento/ao-vivo', [Admin\MonitorController::class, 'live'])->name('monitor.live');
        Route::post('monitoramento/alertas', [Admin\MonitorController::class, 'settings'])->name('monitor.settings');
        Route::post('monitoramento/renovar-certificado', [Admin\MonitorController::class, 'renewSsl'])->middleware('throttle:5,1')->name('monitor.ssl');
        Route::post('monitoramento/limpar-registro', [Admin\MonitorController::class, 'clearLog'])->name('monitor.clear-log');
        Route::get('atualizacoes', [Admin\UpdateController::class, 'index'])->name('updates.index');
        Route::post('atualizacoes/configuracoes', [Admin\UpdateController::class, 'settings'])->name('updates.settings');
        Route::post('atualizacoes/preparar', [Admin\UpdateController::class, 'prepare'])->middleware('throttle:10,1')->name('updates.prepare');
        Route::post('atualizacoes/enviar', [Admin\UpdateController::class, 'upload'])->middleware('throttle:10,1')->name('updates.upload');
        Route::post('atualizacoes/instalar', [Admin\UpdateController::class, 'apply'])->middleware('throttle:5,1')->name('updates.apply');
        Route::post('atualizacoes/desfazer', [Admin\UpdateController::class, 'undo'])->middleware('throttle:5,1')->name('updates.undo');
        Route::get('sistema', [Admin\SystemController::class, 'index'])->name('system.index');
        Route::post('sistema/limpar-cache', [Admin\SystemController::class, 'clearCache'])->name('system.clear');
        Route::post('sistema/limpar-temporarios', [Admin\SystemController::class, 'clearTemp'])->name('system.clear-temp');
        Route::post('sistema/otimizar', [Admin\SystemController::class, 'optimize'])->name('system.optimize');
    });
});

/*
|--------------------------------------------------------------------------
| Site público
|--------------------------------------------------------------------------
*/
Route::get('/', [Site\HomeController::class, 'index'])->name('home');
Route::get('robots.txt', [Site\SeoController::class, 'robots'])->name('robots');
Route::get('ads.txt', [Site\SeoController::class, 'adsTxt'])->name('ads.txt');
Route::get('sitemap.xml', [Site\SeoController::class, 'sitemapIndex'])->middleware('throttle:60,1')->name('sitemap');
Route::get('sitemap-noticias.xml', [Site\SeoController::class, 'newsSitemap'])->middleware('throttle:60,1')->name('sitemap.news');
Route::get('sitemap-materias-{page}.xml', [Site\SeoController::class, 'postsSitemap'])->middleware('throttle:60,1')->whereNumber('page')->name('sitemap.posts');
Route::get('sitemap-paginas.xml', [Site\SeoController::class, 'pagesSitemap'])->middleware('throttle:60,1')->name('sitemap.pages');
// RSS: limite de requisições por IP e sem sessão/cookie (assim a resposta pode ser guardada por navegador, proxy e CDN)
Route::middleware('throttle:feed')->withoutMiddleware([
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
])->group(function (): void {
    Route::get('feed', [Site\SeoController::class, 'feed'])->name('feed');
    Route::get('feed/{category:slug}', [Site\SeoController::class, 'feed'])->name('feed.category');
});
Route::get('favicon.ico', [Site\SeoController::class, 'favicon'])->name('favicon');
Route::get('manifest.webmanifest', [Site\SeoController::class, 'manifest'])->name('manifest');

Route::get('ultimas-noticias', [Site\ListController::class, 'latest'])->name('latest');
Route::get('mais-lidas', [Site\ListController::class, 'mostRead'])->name('most-read');
Route::get('videos', [Site\ListController::class, 'videos'])->name('videos');
Route::get('radio', [Site\LiveController::class, 'radio'])->name('radio');
Route::get('radio/agora', [Site\LiveController::class, 'radioNow'])->middleware('throttle:60,1')->name('radio.now');
Route::get('radio/janela', [Site\LiveController::class, 'radioWindow'])->name('radio.window');
Route::get('tv-ao-vivo', [Site\LiveController::class, 'tv'])->name('tv');
Route::get('opiniao', [Site\ListController::class, 'opinion'])->name('opinion');
Route::get('busca', [Site\ListController::class, 'search'])->middleware('throttle:30,1')->name('search');
Route::get('autor/{slug}', [Site\ListController::class, 'author'])->name('author.show');
Route::get('tag/{slug}', [Site\ListController::class, 'tag'])->name('tag.show');
Route::get('pagina/{slug}', [Site\PageController::class, 'show'])->name('page.show');

Route::get('contato', [Site\ContactController::class, 'show'])->name('contact');
Route::post('contato', [Site\ContactController::class, 'store'])->middleware('throttle:forms')->name('contact.store');
Route::get('envie-sua-noticia', [Site\TipController::class, 'show'])->name('tips.create');
Route::post('envie-sua-noticia', [Site\TipController::class, 'store'])->middleware('throttle:forms')->name('tips.store');

Route::post('newsletter', [Site\NewsletterController::class, 'subscribe'])->middleware('throttle:forms')->name('newsletter.subscribe');
Route::get('newsletter/confirmar/{token}', [Site\NewsletterController::class, 'confirm'])->name('newsletter.confirm');
Route::get('newsletter/cancelar/{token}', [Site\NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');

Route::get('publicidade/{ad}/clique', [Site\AdClickController::class, 'click'])->middleware('throttle:30,1')->name('ads.click');

// Link curto de cada matéria (botão "Copiar link"): /n/123
Route::get('n/{id}', [Site\PostController::class, 'short'])->whereNumber('id')->name('post.short');

// links do site antigo (index.php, noticia.php?id=..., noticias.php?id=...)
Route::get('{page}.php', Site\LegacyRedirectController::class)->where('page', '[A-Za-z0-9_\-]+')->name('legacy.redirect');
// arquivos de verificação de propriedade do site (Search Console, Bing etc.), cadastrados em Configurações › SEO
Route::get('{arquivo}', [Site\SeoController::class, 'verificacao'])->where('arquivo', '[A-Za-z0-9_\-]{3,80}\.(html|txt|xml)')->name('verify.file');
Route::get('{category}', [Site\ListController::class, 'category'])->where('category', '[a-z0-9\-]+')->name('category.show');
Route::get('{category}/{slug}', [Site\PostController::class, 'show'])->where(['category' => '[a-z0-9\-]+', 'slug' => '[a-z0-9\-]+'])->name('post.show');
Route::get('{category}/{slug}/atualizacoes', [Site\PostController::class, 'liveUpdates'])->where(['category' => '[a-z0-9\-]+', 'slug' => '[a-z0-9\-]+'])->name('post.live');
Route::post('{category}/{slug}/comentar', [Site\PostController::class, 'comment'])->middleware('throttle:comments')->where(['category' => '[a-z0-9\-]+', 'slug' => '[a-z0-9\-]+'])->name('post.comment');
