# Instalar em hospedagem com cPanel

Guia passo a passo para quem nunca instalou um site. Leva de 20 a 30 minutos.

[← Voltar para o início](README.md) · Leia antes: [Antes de começar](antes-de-comecar.md)

As telas do cPanel mudam um pouco entre hospedagens, mas os nomes são parecidos. Use a **barra de pesquisa
do cPanel** para achar cada ferramenta. A Hostinger usa o painel **hPanel**: os caminhos dele estão entre
parênteses.

## Visão geral

| Passo | O que fazer | Ferramenta do cPanel |
|---|---|---|
| 1 | Ativar o https (cadeado) | SSL/TLS Status |
| 2 | Criar o banco de dados | Assistente de banco de dados MySQL |
| 3 | Escolher o PHP 8.3 ou mais novo | MultiPHP Manager / Selecionar versão do PHP |
| 4 | Enviar os arquivos | Gerenciador de arquivos |
| 5 | Rodar o instalador | Navegador |
| 6 | Configurar o cron | Trabalhos Cron |
| 7 | Configurar o e-mail e testar | Painel do portal |

Use o pacote **`portal-de-noticias.zip`** (já traz a pasta `vendor/`; veja
[Como baixar](antes-de-comecar.md#2-baixar-o-sistema)). Com ele **não é preciso Terminal**.

## Passo 1: ativar o https

1. Abra **SSL/TLS Status** (hPanel: **Segurança › SSL**).
2. Marque o domínio e clique em **Run AutoSSL**.
3. Aguarde o cadeado verde. Sem AutoSSL, peça ao suporte o "SSL grátis / Let's Encrypt".

O AutoSSL **renova sozinho** antes de vencer, sem você fazer nada. O painel do portal (**Monitoramento**)
mostra a data de vencimento e avisa por e-mail se faltar menos de 14 dias — sinal de que o AutoSSL não
conseguiu renovar (domínio apontado para outro lugar, por exemplo). Nesse caso, clique de novo em
**Run AutoSSL**.

## Passo 2: criar o banco de dados

1. Abra **Assistente de banco de dados MySQL** (hPanel: **Bancos de dados › Gerenciamento**).
2. Dê o nome `portal`. O cPanel coloca o prefixo da conta: fica algo como `conta_portal`.
3. Crie um usuário (ex.: `portal`) com senha forte.
4. Marque **TODOS OS PRIVILÉGIOS**.

Anote:

```
Banco:   conta_portal
Usuário: conta_portal
Senha:   (a senha criada)
Servidor: localhost
```

## Passo 3: escolher o PHP

Em **MultiPHP Manager** (ou **Selecionar versão do PHP**; hPanel: **Avançado › Configuração do PHP**),
escolha **PHP 8.3** ou mais novo para o domínio. Em **Extensões**, confirme `gd`, `zip`, `fileinfo`,
`pdo_mysql`, `mbstring`, `intl` (opcional) e `curl`.

Aumente também (em **Opções** do PHP): `upload_max_filesize = 320M`, `post_max_size = 320M` (para enviar vídeos; só fotos: 64M basta), `memory_limit = 512M`
e `max_execution_time = 300`. Isso deixa enviar vídeos de leitores e importar
arquivos grandes do site antigo.

## Passo 4: enviar os arquivos

1. Abra o **Gerenciador de arquivos** e entre em `public_html` (ou na pasta do domínio).
2. Clique em **Carregar** e envie o `portal-de-noticias.zip`.
3. Clique com o botão direito no ZIP › **Extrair**. Confira se ficaram os arquivos `artisan`, `.htaccess` e as
   pastas `app`, `public`, `vendor` (ative **Configurações › Mostrar arquivos ocultos** para ver o `.htaccess`).
4. Apague o ZIP.

> **Hostinger (hPanel):** a pasta raiz do site não pode ser trocada; instale direto em `public_html` e use o `.htaccess` da raiz ([guia da Hostinger](hostinger.md)).

**O ideal** é o domínio apontar para a pasta `public/` (em **Domínios**, edite a "Raiz do documento" para
`public_html/public`). Se a hospedagem não deixar, tudo bem: o `.htaccess` da raiz encaminha o site para
`public/` e bloqueia o acesso ao resto (`.env`, `storage`, `vendor`).

Permissões (botão direito › **Alterar permissões**): `storage`, `bootstrap/cache` e `public/uploads` com
**755** (ou 775, se a hospedagem pedir).

> **Tem Terminal no cPanel?** Dentro da pasta, rode `bash instalar.sh --cpanel`: ele cria o banco pela UAPI,
> acerta permissões e grava o cron sozinho, e mostra os dados para o passo 5.

## Passo 5: rodar o instalador

Abra `https://seu-dominio`. O instalador abre sozinho:

| Bloco | O que preencher |
|---|---|
| 1. Servidor | Só conferir: tudo com ✔. Um ✘ diz o que corrigir (versão do PHP, extensão, permissão). |
| 2. Portal | Nome do portal, endereço (`https://seu-dominio`), tema inicial, modelo da página inicial e, se quiser, dados de demonstração. |
| 3. Banco de dados | MySQL, servidor `localhost`, porta 3306, banco, usuário e senha do passo 2. |
| 4. Super admin | Seu nome, e-mail e senha (mínimo 8 caracteres). |

Clique em **Instalar o portal**. Ao terminar, a tela de login abre: entre com o e-mail e a senha do super
admin. O endereço `/install` deixa de funcionar.

## Passo 6: configurar o cron

1. Abra **Trabalhos Cron** (hPanel: **Avançado › Cron Jobs**).
2. Em "Configurações comuns" escolha **Uma vez por minuto**.
3. No comando, cole (troque o caminho pela sua pasta; a tela **Sistema** do painel mostra a linha certa):

```
cd /home/CONTA/public_html && php artisan schedule:run >> /dev/null 2>&1
```

Na **Hostinger (hPanel)** o campo do comando não aceita `>>` nem `2>&1`: veja o [guia da Hostinger](hostinger.md#cron-fila-newsletter-backup-automático-estatísticas). Se o `php` do cron for antigo, use o caminho completo, por exemplo `/opt/cpanel/ea-php83/root/usr/bin/php`.

## Passo 7: e-mail e teste

1. No painel, abra **Configurações › Domínio e e-mail**.
2. Em "Forma de envio" escolha **SMTP** e, em "Preencher com", o provedor (Gmail, Outlook, e-mail da
   hospedagem). Para o e-mail da hospedagem, crie a conta em **Contas de e-mail** do cPanel e use o servidor
   `mail.seudominio.com.br`, porta 465, SSL.
3. Salve e clique em **Enviar teste**.
4. Abra o site em outro navegador, confira as notícias, o menu e os anúncios.

## Instalação sem o pacote pronto

Baixou o código sem a pasta `vendor/`? Pelo **Terminal** do cPanel, dentro da pasta, rode
`composer install --no-dev --optimize-autoloader`. Sem Terminal, gere o pacote em outro computador com
`bash docs/ferramentas/empacotar.sh` e envie o ZIP.

## Atualizar para uma nova versão

Pelo **Terminal** do cPanel (ou com o `php` completo, se o do Terminal for antigo):

```bash
cd ~/public_html
php artisan portal:atualizar --verificar   # só confere a versão
php artisan portal:atualizar --sim         # baixa, faz backup, troca só o que mudou e roda as migrações
```

Sem Terminal ou sem acesso ao GitHub: envie o ZIP da versão nova pelo Gerenciador de Arquivos e rode
`php artisan portal:atualizar --arquivo=/home/CONTA/portal-de-noticias.zip --sim`. O painel também atualiza
(**Administração › Atualizações**). O guia completo está em [atualizacoes.md](../atualizacoes.md).

## Problemas comuns

| Sintoma | Solução |
|---|---|
| Tela branca ou erro 500 | Permissões de `storage/`, `bootstrap/cache/` e `public/uploads/`. Veja o motivo em `storage/logs/`. |
| "Access denied for user" no instalador | O banco e o usuário levam o prefixo da conta (`conta_portal`). Confira os privilégios do passo 2. |
| Erro 419 ao instalar | Abra o site pelo mesmo endereço informado (com ou sem `www`). |
| A página inicial abre sem estilo | O domínio aponta para a raiz e o `.htaccess` não foi extraído. Mostre os arquivos ocultos e confira. |
| Envio de imagem falha | Aumente `upload_max_filesize` e `post_max_size` (passo 3). |
| Logo ou foto não troca, mas a tela diz "salvo" | O arquivo passou do limite do PHP (o padrão de muitas hospedagens é 2 MB). Aumente `upload_max_filesize` e `post_max_size` para 64M no passo 3, ou envie um arquivo menor. |
| A hospedagem desativa funções do PHP (`set_time_limit`, `disk_free_space`, `proc_open`...) | O portal funciona assim mesmo: ele confere antes de usar. Importações e backups grandes podem parar pelo tempo limite; nesse caso, rode pelo Terminal (`php artisan portal:import`, `php artisan portal:backup`). |
