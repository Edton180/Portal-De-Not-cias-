<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    @include('partials.favicon')
    <title>{{ setting('radio.name') ?: 'Rádio ao vivo' }}</title>
    <style>{!! \App\Support\Theme::cssVariables() !!}</style>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ config('portal.version') }}">
</head>
<body class="radio-window">
    @include('site.partials.radio-player', ['variant' => 'block'])
    <p class="radio-window-help">Deixe esta janela aberta: a rádio continua tocando enquanto você navega no site.</p>
    <script src="{{ asset('js/site.js') }}?v={{ config('portal.version') }}" defer></script>
</body>
</html>
