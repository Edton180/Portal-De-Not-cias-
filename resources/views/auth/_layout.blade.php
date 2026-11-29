<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>@yield('title') · {{ setting('site.name') }}</title>
    <link rel="icon" href="{{ setting('site.favicon') ? media_url(setting('site.favicon'), 'original') : asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/painel.css') }}?v={{ config('portal.version') }}">
</head>
<body class="auth-page">
<div class="auth-box">
    <a class="auth-logo" href="{{ route('home') }}"><span class="adm-logo">{{ mb_substr(setting('site.name'), 0, 1) }}</span>{{ setting('site.name') }}</a>
    @yield('content')
    <p class="auth-foot">Desenvolvido por <a href="{{ config('portal.author.url') }}" target="_blank" rel="noopener">{{ config('portal.author.name') }}</a></p>
</div>
</body>
</html>
