<!doctype html><html lang="pt-BR"><meta charset="utf-8"><link rel="icon" href="/favicon.ico"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Muitas tentativas</title>
<link rel="stylesheet" href="{{ asset('css/painel.css') }}">
<body class="auth-page"><div class="auth-box"><h1>Muitas tentativas</h1><p>Você fez muitos pedidos seguidos. Espere um minuto e tente de novo.</p><p><a class="btn" href="{{ url()->previous() ?: url('/') }}">Voltar</a></p></div></body></html>
