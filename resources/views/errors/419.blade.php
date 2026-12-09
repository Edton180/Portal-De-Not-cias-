<!doctype html><html lang="pt-BR"><meta charset="utf-8"><link rel="icon" href="/favicon.ico"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Página expirada</title>
<link rel="stylesheet" href="{{ asset('css/painel.css') }}">
<body class="auth-page"><div class="auth-box"><h1>A página expirou</h1><p>Por segurança, formulários abertos há muito tempo expiram. Volte, atualize a página e envie de novo.</p><p><a class="btn" href="{{ url()->previous() ?: url('/') }}">Voltar</a></p></div></body></html>
