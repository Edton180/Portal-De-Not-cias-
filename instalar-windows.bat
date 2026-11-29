@echo off
rem Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
rem Auto instalador para testar no Windows (localhost). Dê dois cliques neste arquivo.
rem Precisa do PHP 8.3+ (e do MySQL/MariaDB, ou use SQLite): o Laragon traz tudo pronto (veja docs\instalacao\computador.md).
chcp 65001 >nul
setlocal
cd /d "%~dp0"
title Portal de Notícias - instalador

echo.
echo  Portal de Notícias - instalacao no computador
echo  -------------------------------------------
echo.

where php >nul 2>nul
if errorlevel 1 (
    echo  [X] PHP nao encontrado. Instale o Laragon ou o XAMPP e abra este arquivo pelo terminal dele.
    echo      Passo a passo: docs\instalacao\computador.md
    goto fim
)
php -r "exit(version_compare(PHP_VERSION, '8.3.0', '>=') ? 0 : 1);"
if errorlevel 1 (
    echo  [X] E preciso o PHP 8.3 ou mais novo. No Laragon: Menu ^> PHP ^> Versao.
    goto fim
)
php -m | findstr /i /x "pdo_mysql pdo_sqlite" >nul || (
    echo  [X] Ative a extensao pdo_mysql ^(MySQL/MariaDB^) ou pdo_sqlite ^(SQLite^) no php.ini.
    goto fim
)
for %%e in (mbstring openssl fileinfo gd zip curl dom) do (
    php -m | findstr /i /x "%%e" >nul || (
        echo  [X] Extensao do PHP desativada: %%e. Ative no php.ini ^(linha extension=%%e^).
        goto fim
    )
)
echo  [OK] PHP e extensoes

if exist vendor\autoload.php (
    echo  [OK] Bibliotecas ja instaladas
) else (
    echo  Instalando as bibliotecas, aguarde...
    where composer >nul 2>nul
    if errorlevel 1 (
        php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
        php composer-setup.php --quiet
        del composer-setup.php
        php composer.phar install --no-dev --prefer-dist --optimize-autoloader --no-interaction
    ) else (
        call composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
    )
    if not exist vendor\autoload.php (
        echo  [X] As bibliotecas nao foram instaladas. Confira a internet e rode de novo.
        goto fim
    )
    echo  [OK] Bibliotecas instaladas
)

if not exist .env copy .env.example .env >nul
findstr /b "APP_KEY=base64:" .env >nul || php artisan key:generate --force --quiet
php artisan optimize:clear --quiet

set PORTA=8000
:porta
netstat -an | findstr /r /c:":%PORTA% .*LISTENING" >nul && (
    echo  [!] Porta %PORTA% ocupada, tentando a proxima
    set /a PORTA+=1
    goto porta
)

echo.
echo  Pronto! O navegador vai abrir em http://127.0.0.1:%PORTA%
echo  No instalador escolha SQLite ^(sem configurar nada^) ou MySQL ^(no Laragon: usuario root, senha em branco^).
echo  Deixe esta janela aberta enquanto usa o sistema. Para parar: feche a janela.
echo.
start "" "http://127.0.0.1:%PORTA%"
rem Servidor embutido do PHP com o roteador server.php (limites de memoria e tempo). Nao usa "artisan serve":
rem ele congela o .env antigo no ambiente e reinicia ao gravar o .env, derrubando a instalacao no meio.
rem Se o servidor cair, ele e reiniciado sozinho; o instalador do navegador pode ser repetido sem erro.
set QUEDAS=0
:servidor
php -S 127.0.0.1:%PORTA% -t public server.php
set /a QUEDAS+=1
if %QUEDAS% GEQ 5 (
    echo  [X] O servidor caiu 5 vezes. Veja o motivo em storage\logs\laravel.log
    goto fim
)
echo  [!] O servidor parou. Reiniciando em 3 segundos; se a instalacao estava rodando, clique em Instalar de novo.
timeout /t 3 /nobreak >nul
goto servidor

:fim
echo.
pause
