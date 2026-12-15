<?php

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Sem a pasta vendor/ (bibliotecas), explica o que fazer em vez de mostrar um erro do PHP.
if (! file_exists(__DIR__.'/../vendor/autoload.php')) {
    http_response_code(503);
    exit('<!doctype html><meta charset="utf-8"><title>Portal de Notícias</title>'
        .'<body style="font-family:sans-serif;max-width:640px;margin:10vh auto;padding:0 16px;line-height:1.5">'
        .'<h1>Falta instalar as bibliotecas</h1><p>A pasta <code>vendor/</code> não foi encontrada. '
        .'Envie o pacote pronto <b>portal-de-noticias.zip</b>, que já traz essa pasta, ou rode '
        .'<code>composer install --no-dev</code> na pasta do sistema.</p>'
        .'<p>Passo a passo: <code>docs/instalacao/README.md</code>.</p></body>');
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
