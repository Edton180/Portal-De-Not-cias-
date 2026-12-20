{{-- Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados. Desenvolvido por Edton Braz. --}}
@php
    $siteName = setting('site.name');
    $t = theme();
    $pageTitle = trim($__env->yieldContent('title'));
    $fullTitle = $pageTitle !== '' ? $pageTitle.' | '.$siteName : $siteName.' - '.setting('site.tagline');
    $description = trim($__env->yieldContent('description')) ?: setting('seo.description');
    $ogImage = trim($__env->yieldContent('og_image')) ?: (setting('seo.og_image') ? media_url(setting('seo.og_image'), 'original') : null);
    $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    $feed = app(\App\Services\NewsFeed::class);
    $ads = app(\App\Services\AdService::class);
    // páginas sem conteúdo editorial (aviso, agradecimento, erro, busca vazia, login) nunca levam anúncio
    if (trim($__env->yieldContent('noindex')) !== '' || request()->routeIs('page.show', 'contact', 'tips.create', 'login*', 'password.*')) {
        $ads->disableForPage();
    }
    $consentNeeded = (bool) setting('privacy.cookie_banner', true);
    $isPreview = $isPreview ?? false;
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ \App\Support\Theme::isDark() ? 'is-dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 300) }}">
    @if (setting('seo.keywords'))<meta name="keywords" content="{{ setting('seo.keywords') }}">@endif
    @if ($isPreview)
        <meta name="robots" content="noindex,nofollow">
    @elseif (trim($__env->yieldContent('noindex')) !== '')
        <meta name="robots" content="noindex,follow">
    @else
        <meta name="robots" content="index,follow,max-image-preview:large">
    @endif
    @if (! $isPreview)<link rel="canonical" href="{{ $canonical }}">@endif
    <meta name="theme-color" content="{{ $t['colors']['header_bg'] }}">
    @if (! $isPreview)
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $pageTitle !== '' ? $pageTitle : $siteName }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 300) }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}"><meta name="twitter:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    @endif
    @yield('meta')
    @if (setting('seo.google_verification'))<meta name="google-site-verification" content="{{ setting('seo.google_verification') }}">@endif
    @if (setting('seo.bing_verification'))<meta name="msvalidate.01" content="{{ setting('seo.bing_verification') }}">@endif
    {!! \App\Support\Verificacao::tagsDoTopo() !!}
    @include('partials.favicon')
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="preconnect" href="https://i.ytimg.com" crossorigin>
    @if (setting('ads.adsense_client'))<link rel="preconnect" href="https://pagead2.googlesyndication.com" crossorigin>@endif
    @if (setting('site.rss_enabled'))<link rel="alternate" type="application/rss+xml" title="{{ $siteName }}" href="{{ route('feed') }}">@endif
    <style>{!! \App\Support\Theme::cssVariables() !!}</style>
@php($gl = ['padrao' => [12, 12, 8, 4, 4, 4], 'medio' => [24, 22, 16, 10, 10, 8], 'grande' => [36, 32, 24, 16, 14, 12], 'extra' => [48, 42, 32, 24, 20, 16]])
    @php($gd = $gl[setting('site.gap_pc', 'padrao')] ?? $gl['padrao'])@php($gt = $gl[setting('site.gap_tab', 'padrao')] ?? $gl['padrao'])@php($gc = $gl[setting('site.gap_cel', 'padrao')] ?? $gl['padrao'])
    <style>:root{--gap-d:{{ $gd[0] }}px;--gap-t:{{ $gt[1] }}px;--gap-c:{{ $gc[2] }}px;--gapv-d:{{ $gd[3] }}px;--gapv-t:{{ $gt[4] }}px;--gapv-c:{{ $gc[5] }}px}</style>
    <style>:root{--etiq-bg:{{ setting('site.etiqueta_fundo', '#000000') }};--etiq-txt:{{ setting('site.etiqueta_texto', '#ffffff') }};--etiq-op:{{ (int) setting('site.etiqueta_opacidade', 100) }}%;--etiq-top:{{ (int) setting('site.etiqueta_texto_opacidade', 100) }}%@if (preg_match('/^#[0-9a-fA-F]{6}$/', (string) setting('site.nome_cor')));--brand-color:{{ setting('site.nome_cor') }}@endif}@if (setting('ui.cantos_retos', true))body{--radius:0px;--radius-etq:0px}@endif</style>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ config('portal.version') }}">
    @if (setting('theme.custom_css'))<style>{!! str_replace('<', '\\3C ', (string) setting('theme.custom_css')) !!}</style>@endif
    @if (! $isPreview)<script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'NewsMediaOrganization',
        'name' => $siteName,
        'url' => url('/'),
        'logo' => setting('site.logo') ? media_url(setting('site.logo'), 'original') : null,
        'sameAs' => array_values(array_filter([setting('social.facebook'), setting('social.instagram'), setting('social.x'), setting('social.youtube'), setting('social.tiktok')])),
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>@endif
    @if (! $isPreview)@yield('jsonld')@endif
    @if (! $isPreview)@include('site.partials.analytics')@endif
    @if (! $isPreview){!! $ads->headScripts() !!}@endif
    @if (! $isPreview){!! setting('scripts.head') !!}@endif
</head>
<body class="theme-{{ $t['key'] }} layout-{{ $t['layout'] }} header-{{ $t['header'] }}@foreach (['pc', 'tab', 'cel'] as $ap)@if (setting('site.alinha_'.$ap) === 'centro') logo-centro-{{ $ap }}@endif @endforeach @yield('body_class')">
<a class="skip" href="#conteudo">Pular para o conteúdo</a>

@if (\App\Support\LiveMedia::radioAt('topbar'))<div class="radio-topbar">@include('site.partials.radio-player', ['variant' => 'bar'])</div>@endif


<header class="site-header">
    <div class="wrap header-in">
        <button class="menu-toggle" type="button" aria-label="Abrir menu" aria-expanded="false" data-menu-toggle><span></span><span></span><span></span></button>
        @php($modo = setting('site.cabecalho_modo', 'auto'))
        @php($comLogo = $modo !== 'nome' && setting('site.logo'))
        @php($nomePos = setting('site.cabecalho_nome_posicao', 'lado') === 'embaixo' ? 'embaixo' : 'lado')
        <a class="brand brand-{{ $nomePos }}" href="{{ route('home') }}" aria-label="{{ $siteName }} - página inicial">
            @if ($comLogo)
                <img src="{{ media_url(setting('site.logo'), 'original') }}" alt="{{ $siteName }}">
                @if (setting('site.logo_lateral'))<img class="brand-lateral" src="{{ media_url(setting('site.logo_lateral'), 'original') }}" alt="">@endif
            @endif
            @if ($modo === 'nome' || $modo === 'logo_nome' || ! $comLogo)
                <span class="brand-text">{{ $siteName }}</span>
            @endif
        </a>
        @if ($t['header'] === 'central')<span class="header-tagline">{{ setting('site.tagline') }}</span>@endif
        <div class="header-ad">@ad('header_side')</div>
        @if (\App\Support\LiveMedia::tvAt('header'))<a class="header-live header-tv" href="{{ route('tv') }}">@include('site.partials.icon', ['n' => 'tv', 'size' => 18])<span>TV ao vivo</span></a>@endif
        @if (\App\Support\LiveMedia::radioAt('header'))<a class="header-live header-radio" href="{{ route('radio') }}">@include('site.partials.icon', ['n' => 'radio', 'size' => 18])<span>Ouça ao vivo</span></a>@endif
        @if (setting('ui.show_search', true))
        <form class="hsearch" action="{{ route('search') }}" method="get" role="search">
            <input class="hsearch-input" type="search" name="q" placeholder="Buscar notícias" aria-label="Buscar notícias" maxlength="120" autocomplete="off" value="{{ request('q') }}">
            <button class="search-toggle" type="submit" aria-label="Buscar notícias" aria-expanded="false" aria-controls="busca-topo" data-search-toggle>@include('site.partials.icon', ['n' => 'search'])</button>
        </form>
        @endif
    </div>
    @if (setting('ui.show_search', true))
    <div class="search-panel" id="busca-topo" data-search-panel hidden>
        <form class="wrap search-panel-in" action="{{ route('search') }}" method="get" role="search">
            <input type="search" name="q" placeholder="O que você procura?" aria-label="Buscar notícias" value="{{ request('q') }}" maxlength="120" autocomplete="off">
            <button type="submit">Buscar</button>
        </form>
    </div>
    @endif
    <nav class="mainnav" aria-label="Editorias" data-menu>
        <div class="wrap mainnav-in">
            <a class="mainnav-home" href="{{ route('home') }}">Início</a>
            @foreach ($feed->menu('header') as $item)
                <div class="mainnav-item {{ ! empty($item->children) && count($item->children) ? 'has-sub' : '' }}">
                    <a href="{{ $item->href }}" @if ($item->new_tab) target="_blank" rel="noopener" @endif @if ($item->color) style="--item-color: {{ $item->color }}" @endif>{{ $item->label }}</a>
                    @if (! empty($item->children) && count($item->children))
                        <button class="sub-toggle" type="button" aria-label="Abrir {{ $item->label }}" data-sub-toggle>▾</button>
                        <div class="submenu">
                            @foreach ($item->children as $child)
                                <a href="{{ $child->href }}" @if ($child->new_tab) target="_blank" rel="noopener" @endif>{{ $child->label }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </nav>
</header>

@ad('header_top')

@include('site.partials.breaking', ['items' => $feed->breaking()])

<div class="rail rail-left">@ad('rail_left')</div>
<div class="rail rail-right">@ad('rail_right')</div>

<main id="conteudo" class="site-main">
    @yield('content')
</main>

<div class="wrap">@ad('footer_top')</div>

<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="footer-brand">
            @if (setting('site.logo_footer') || setting('site.logo'))
                <img src="{{ media_url(setting('site.logo_footer') ?: setting('site.logo'), 'original') }}" alt="{{ $siteName }}">
            @else
                <strong class="brand-text">{{ $siteName }}</strong>
            @endif
            <p>{{ setting('site.tagline') }}</p>
            <div class="footer-social">@include('site.partials.social', ['size' => 20])</div>
            @if (\App\Support\LiveMedia::radioAt('footer'))@include('site.partials.radio-player', ['variant' => 'mini'])@endif
            @if (\App\Support\LiveMedia::tvAt('footer'))<a class="footer-live" href="{{ route('tv') }}">@include('site.partials.icon', ['n' => 'tv', 'size' => 18]) {{ setting('tv.name') ?: 'TV ao vivo' }}</a>@endif
        </div>
        @if ($feed->menu('header')->isNotEmpty())
        <div>
            <h3>Editorias</h3>
            <ul>
                @foreach ($feed->menu('header')->take(12) as $item)<li><a href="{{ $item->href }}">{{ $item->label }}</a></li>@endforeach
            </ul>
        </div>
        @endif
        <div>
            <h3>Institucional</h3>
            <ul>
                @foreach ($feed->menu('footer') as $item)<li><a href="{{ $item->href }}" @if ($item->new_tab) target="_blank" rel="noopener" @endif>{{ $item->label }}</a></li>@endforeach
                @foreach ($feed->footerPages() as $p)<li><a href="{{ route('page.show', $p->slug) }}">{{ $p->title }}</a></li>@endforeach
                @php($jaNoRodape = $feed->menu('footer')->pluck('href')->all())
                @foreach ($feed->menu('top') as $item)@unless (in_array($item->href, $jaNoRodape, true))<li><a href="{{ $item->href }}" @if ($item->new_tab) target="_blank" rel="noopener" @endif>{{ $item->label }}</a></li>@endunless @endforeach
                <li><a href="{{ route('contact') }}">Fale conosco</a></li>
            </ul>
        </div>
        <div>
            <h3>Interatividade</h3>
            <ul>
                @if (setting('tips.enabled', true))<li><a href="{{ route('tips.create') }}">Envie sua notícia</a></li>@endif
                @if (\App\Support\LiveMedia::radioOn())<li><a href="{{ route('radio') }}">Rádio ao vivo</a></li>@endif
                @if (\App\Support\LiveMedia::tvOn())<li><a href="{{ route('tv') }}">TV ao vivo</a></li>@endif
                @if (setting('ui.footer_extra', true))
                <li><a href="{{ route('latest') }}">Últimas notícias</a></li>
                <li><a href="{{ route('most-read') }}">Mais lidas</a></li>
                <li><a href="{{ route('videos') }}">Vídeos</a></li>
                @if (setting('site.rss_enabled'))<li><a href="{{ route('feed') }}">RSS</a></li>@endif
                @endif
                @if ($consentNeeded)<li><a href="#" data-cookie-settings>Preferências de cookies</a></li>@endif
            </ul>
            @if (setting('newsletter.enabled', true))
                @include('site.partials.newsletter-form', ['compact' => true])
            @endif
        </div>
    </div>
    <div class="wrap">@ad('footer_bottom')</div>
    <div class="wrap footer-bottom">
        @if (setting('ui.show_date', true) || \App\Support\LiveMedia::weatherOn())
        <p class="footer-date">
            @if (setting('ui.show_date', true))<span class="topbar-date">{{ ucfirst(date_long_br()) }}</span>@endif
            @if (\App\Support\LiveMedia::weatherOn())<a class="topbar-weather" href="{{ \App\Support\LiveMedia::safeUrl((string) setting('weather.url')) }}" target="_blank" rel="noopener">@include('site.partials.icon', ['n' => 'cloud', 'size' => 16]) {{ setting('weather.city') ?: 'Clima' }}</a>@endif
        </p>
        @endif
        <p>
            @if (trim((string) setting('site.copyright')) !== ''){{ str_replace('{ano}', (string) now()->year, trim((string) setting('site.copyright'))) }}@else© {{ now()->year }} {{ $siteName }}. Todos os direitos reservados.@endif
            @if (setting('site.cnpj')) CNPJ {{ setting('site.cnpj') }}. @endif
            @if (setting('site.editor_in_chief')) Editor-chefe: {{ setting('site.editor_in_chief') }}. @endif
            @if (setting('site.address')) {{ setting('site.address') }}. @endif
            @if (setting('privacy.dpo_email')) Encarregado de dados (LGPD): <a href="mailto:{{ setting('privacy.dpo_email') }}">{{ setting('privacy.dpo_email') }}</a>. @endif
        </p>
        @if (auth()->check())
            <p class="footer-login"><a href="{{ route('admin.dashboard') }}">Painel</a></p>
        @elseif (setting('ui.show_login', true))
            <p class="footer-login"><a href="{{ route('login') }}">Entrar</a></p>
        @endif
        <nav class="footer-legal" aria-label="Informações legais">
            @foreach (\App\Support\PaginasObrigatorias::linksDoRodape() as $slugLegal => $rotuloLegal)<a href="{{ route('page.show', $slugLegal) }}">{{ $rotuloLegal }}</a> · @endforeach
            <a href="{{ route('contact') }}">Contato</a>@if ($consentNeeded) · <a href="#" data-cookie-settings>Preferências de cookies</a>@endif
        </nav>
        <p class="credit">Desenvolvido por <a href="{{ config('portal.author.url') }}" target="_blank" rel="noopener">{{ config('portal.author.name') }}</a></p>
    </div>
</footer>

@if (! $isPreview)@include('site.partials.floating')@endif

<div class="mobile-sticky" data-mobile-sticky>
    @ad('mobile_sticky')
</div>

@php($popup = $ads->render('popup'))
@if ($popup !== '')
    <div class="ad-popup" data-ad-popup data-hours="{{ (int) setting('ads.popup_hours', 12) }}" hidden>
        <div class="ad-popup-box">
            <button type="button" class="ad-popup-close" aria-label="Fechar anúncio" data-ad-popup-close>×</button>
            {!! $popup !!}
        </div>
    </div>
@endif

@if ($consentNeeded)
    <div class="cookie-bar pos-{{ setting('privacy.position', 'bottom') }}" data-cookie-bar data-days="{{ (int) setting('privacy.consent_days', 180) }}" hidden>
        <p>{{ setting('privacy.cookie_text') }} <a href="{{ route('page.show', setting('privacy.policy_page', 'politica-de-privacidade')) }}">Política de privacidade</a>.</p>
        <div>
            <button type="button" class="btn btn-ghost" data-cookie="necessary">{{ setting('privacy.reject_label', 'Só os necessários') }}</button>
            <button type="button" class="btn" data-cookie="all">{{ setting('privacy.accept_label', 'Aceitar todos') }}</button>
        </div>
    </div>
@endif

<script src="{{ asset('js/site.js') }}?v={{ config('portal.version') }}" defer></script>
@if (! $isPreview){!! $ads->footerScripts() !!}@endif
@if (! $isPreview){!! setting('scripts.body') !!}@endif
</body>
</html>

