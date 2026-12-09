<!doctype html><html lang="pt-BR"><meta charset="utf-8"><link rel="icon" href="/favicon.ico"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sem permissão</title>
<link rel="stylesheet" href="{{ asset('css/painel.css') }}">
<body class="auth-page"><div class="auth-box"><h1>Sem permissão</h1><p>{{ $exception->getMessage() ?: 'Seu perfil de acesso não permite abrir esta tela.' }}</p><p><a class="btn" href="{{ url('/painel') }}">Voltar ao painel</a></p></div></body></html>
