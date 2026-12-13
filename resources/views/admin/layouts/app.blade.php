{{-- Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados. Desenvolvido por Edton Braz. --}}
@php
    $u = auth()->user();
    $can = fn (string ...$p) => collect($p)->contains(fn ($x) => $u->hasPermission($x));
    $pendingComments = $can('comments.moderate') ? \App\Models\Comment::where('status', 'pending')->count() : 0;
    $newTips = $can('messages.manage') ? \App\Models\NewsTip::where('status', 'new')->count() : 0;
    $unread = $can('messages.manage') ? \App\Models\ContactMessage::whereNull('read_at')->count() : 0;
    $review = $can('posts.publish') ? \App\Models\Post::where('status', 'review')->count() : 0;
    $nav = [
        ['Painel', null, [
            ['admin.dashboard', 'Visão geral', 'dashboard', true, 0],
            ['admin.manual.index', 'Manual do sistema', 'page', true, 0],
        ]],
        ['Conteúdo', null, [
            ['admin.posts.index', 'Notícias', 'posts', $can('posts.create', 'posts.edit_all'), $review],
            ['admin.posts.create', 'Escrever notícia', 'plus', $can('posts.create'), 0],
            ['admin.categories.index', 'Editorias', 'folder', $can('categories.manage'), 0],
            ['admin.tags.index', 'Tags', 'tag', $can('tags.manage'), 0],
            ['admin.media.index', 'Imagens e vídeos', 'image', $can('media.manage', 'posts.create'), 0],
            ['admin.comments.index', 'Comentários', 'chat', $can('comments.moderate'), $pendingComments],
            ['admin.pages.index', 'Páginas', 'page', $can('pages.manage'), 0],
            ['admin.import.index', 'Importar matérias', 'inbox', $can('posts.edit_all'), 0],
            ['admin.organizar.index', 'Organizar matérias', 'folder', $can('posts.edit_all'), 0],
            ['admin.fotos.index', 'Fotos repetidas', 'image', $can('system.manage'), 0],
            ['admin.sources.index', 'Fontes automáticas', 'rss', $can('posts.edit_all'), 0],
            ['admin.bulk.index', 'Adicionar em massa', 'stack', $can('posts.edit_all'), 0],
        ]],
        ['Organização do site', null, [
            ['admin.home.index', 'Página inicial', 'layout', $can('home.manage'), 0],
            ['admin.menus.index', 'Menus e abas', 'menu', $can('menus.manage'), 0],
            ['admin.themes.index', 'Temas e cores', 'brush', $can('themes.manage'), 0],
        ]],
        ['Rádio', null, [
            ['admin.radio.index', 'Rádio e músicas', 'radio', $can('radio.manage'), 0],
        ]],
        ['Publicidade', null, [
            ['admin.ads.index', 'Anúncios', 'megaphone', $can('ads.manage'), 0],
            ['admin.ads.positions', 'Posições e carrossel', 'grid', $can('ads.manage'), 0],
            ['admin.ads.report', 'Relatório', 'chart', $can('ads.manage'), 0],
            ['admin.advertisers.index', 'Anunciantes', 'users', $can('ads.manage'), 0],
        ]],
        ['Leitores', null, [
            ['admin.tips.index', 'Envie sua notícia', 'inbox', $can('messages.manage'), $newTips],
            ['admin.messages.index', 'Fale conosco', 'mail', $can('messages.manage'), $unread],
            ['admin.newsletter.index', 'Newsletter', 'send', $can('newsletter.manage'), 0],
        ]],
        ['Administração', null, [
            ['admin.users.index', 'Usuários e acessos', 'users', $can('users.manage'), 0],
            ['admin.settings.edit', 'Configurações', 'gear', $can('settings.manage'), 0],
            ['admin.activity.index', 'Atividades', 'list', $can('activity.view'), 0],
            ['admin.backups.index', 'Backups', 'archive', $can('backups.manage'), 0],
            ['admin.monitor.index', 'Monitoramento', 'pulse', $can('system.manage'), $can('system.manage') ? \Illuminate\Support\Facades\Cache::remember('monitor.alert_count', 300, fn () => count(\App\Support\ServerMonitor::alerts())) : 0],
            ['admin.updates.index', 'Atualizações', 'refresh', $can('system.manage'), (setting('update.latest') && version_compare((string) setting('update.latest'), (string) config('portal.version'), '>')) ? 1 : 0],
            ['admin.system.index', 'Sistema', 'server', $can('system.manage'), 0],
        ]],
    ];
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Painel') · {{ setting('site.name') }}</title>
    @include('partials.favicon')
    <link rel="stylesheet" href="{{ asset('css/painel.css') }}?v={{ config('portal.version') }}">
</head>
<body class="adm">
<aside class="adm-side" data-side id="menu-painel">
    <button class="adm-side-close" type="button" data-side-close aria-label="Esconder o menu" title="Esconder o menu">✕</button>
    <a class="adm-brand" href="{{ route('admin.dashboard') }}">
        <span class="adm-logo">{{ mb_substr(setting('site.name'), 0, 1) }}</span>
        <span><strong>{{ setting('site.name') }}</strong><small>Painel administrativo</small></span>
    </a>
    <nav class="adm-nav">
        @foreach ($nav as [$group, $_, $items])
            @php($visible = collect($items)->filter(fn ($i) => $i[3]))
            @if ($visible->isNotEmpty())
                <div class="adm-group">{{ $group }}</div>
                @foreach ($visible as [$route, $label, $icon, $show, $badge])
                    @php($active = request()->routeIs($route) || (str_ends_with($route, '.index') && request()->routeIs(str_replace('.index', '.*', $route)) && ! request()->routeIs('admin.posts.create') && ! request()->routeIs('admin.ads.positions') && ! request()->routeIs('admin.ads.report')))
                    <a href="{{ route($route) }}" class="{{ $active ? 'on' : '' }}">
                        @include('admin.partials.icon', ['n' => $icon])<span>{{ $label }}</span>
                        @if ($badge)<b class="badge">{{ $badge }}</b>@endif
                    </a>
                @endforeach
            @endif
        @endforeach
    </nav>
    <p class="adm-credit">Portal de Notícias v{{ config('portal.version') }}<br>Desenvolvido por <a href="{{ config('portal.author.url') }}" target="_blank" rel="noopener">{{ config('portal.author.name') }}</a></p>
</aside>
<div class="adm-backdrop" data-side-close aria-hidden="true"></div>
<div class="adm-main">
    <header class="adm-top">
        <button class="adm-burger" type="button" data-side-toggle aria-controls="menu-painel" aria-label="Mostrar ou esconder o menu" title="Mostrar ou esconder o menu">☰</button>
        @if ($u->hasPermission('posts.create') || $u->hasPermission('posts.edit_all'))<form class="adm-search" action="{{ route('admin.posts.index') }}" method="get"><input type="search" name="q" placeholder="Buscar notícia pelo título ou número" value="{{ request()->routeIs('admin.posts.index') ? request('q') : '' }}"></form>@else<span class="adm-search"></span>@endif
        <a class="btn btn-sm btn-ghost" href="{{ route('home') }}" target="_blank" rel="noopener">Ver o site ↗</a>
        @if ($u->hasPermission('posts.create'))<a class="btn btn-sm" href="{{ route('admin.posts.create') }}">+ Notícia</a>@endif
        <div class="adm-user" data-dropdown>
            <button type="button" data-dropdown-toggle>
                @if ($u->avatarUrl())<img src="{{ $u->avatarUrl() }}" alt="">@else<span class="avatar">{{ $u->initials() }}</span>@endif
                <span class="adm-user-name">{{ $u->name }}<small>{{ $u->role->label() }}</small></span>
            </button>
            <div class="dropdown">
                <a href="{{ route('admin.profile.edit') }}">Meu perfil</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sair</button></form>
            </div>
        </div>
    </header>
    <main class="adm-content">
        @if (session('success'))<div class="alert ok" data-autohide>{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert err">{{ session('error') }}</div>@endif
        @if ($errors->any())
            <div class="alert err"><strong>Confira:</strong><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        <div class="page-head">
            <div>
                <h1>@yield('title', 'Painel')</h1>
                @hasSection('subtitle')<p>@yield('subtitle')</p>@endif
            </div>
            <div class="page-actions">@yield('actions')</div>
        </div>
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/painel.js') }}?v={{ config('portal.version') }}" defer></script>
</body>
</html>
