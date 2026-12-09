# Instalar na Hostinger (hPanel), direto do GitHub ou pelo pacote

Guia passo a passo para quem nunca instalou um site. Leva de 20 a 40 minutos.

[← Voltar para o início](README.md) · Leia antes: [Antes de começar](antes-de-comecar.md)

## Antes de tudo: segurança do que já existe

1. **Gere um backup novo** em hPanel › **Arquivos › Backups** e espere terminar. Os backups da Hostinger
   guardam arquivos e banco separados; **restaurar substitui** o que está no ar agora.
2. Se já há um site no ar, **não instale por cima**. Use o guia
   [Trocar o site antigo](../trocar-site-antigo-hostinger.md): ele monta o portal num endereço provisório,
   testa e só depois faz a troca.
3. Baixe o backup (arquivos e `.sql`) para o seu computador ou Google Drive. É a sua volta, se algo der errado.

## Qual caminho escolher

| Caminho | Quando usar | Precisa de SSH? |
|---|---|---|
| **A. Pacote pronto (recomendado)** | Qualquer plano. Já traz a pasta `vendor/`. | Não |
| **B. Deploy do GitHub pelo hPanel** | Quer receber atualizações do repositório com um clique. | Sim, uma vez (para o Composer) |
| **C. Terminal (SSH) com `git clone`** | Plano Business ou maior; quer controle total. | Sim |

> A "Git" do hPanel (Avançado › Git) copia o repositório para a pasta que você escolher (padrão
> `public_html`) usando o login do GitHub, sem chaves SSH. **Ela só copia arquivos:** não cria o banco de
> dados (você cria no passo 2) e a Hostinger não informa que rode o Composer, então a pasta `vendor/` (que o
> GitHub não guarda) não vem. Por isso o caminho B pede um passo extra por SSH. Depois do primeiro deploy,
> **cada envio (push) para o branch publica de novo sozinho**: use um branch estável (por exemplo `main`
> só com versões prontas). Trocar o repositório ligado ao deploy sobrescreve arquivos da pasta de destino;
> o `.env` e a pasta `public/uploads` não estão no GitHub, então um deploy normal não os apaga.

## Passos comuns aos três caminhos

### 1. PHP 8.3 ou mais novo
hPanel › **Avançado › Configuração do PHP** › escolha **PHP 8.3** (ou superior). Em **Extensões**, confirme
`gd`, `zip`, `fileinfo`, `pdo_mysql`, `mbstring`, `curl`. Em **Opções**, ponha `upload_max_filesize = 128M`,
`post_max_size = 128M`, `memory_limit = 512M`, `max_execution_time = 300`.
O envio do backup do site antigo é feito em partes, então funciona mesmo com limites menores; a tela
**Administração › Sistema** mostra a conferência deste servidor.

### 2. Banco de dados
hPanel › **Bancos de dados › Gerenciamento**: crie banco, usuário e senha forte. Anote os três (o nome vem
com o prefixo `u123456789_`). Servidor: `localhost`.

### 3. https (cadeado)
hPanel › **Segurança › SSL**: ative o SSL grátis do domínio. A Hostinger **renova sozinha**. Depois, em
**Configurações › Domínio e e-mail** do portal, marque **Forçar https**. A tela **Monitoramento** mostra a
data de vencimento e avisa se faltar menos de 14 dias.

## Caminho A: pacote pronto

1. No GitHub do projeto, abra **Releases** e baixe `portal-de-noticias.zip` da versão mais nova (o pacote
   também aparece em **Actions**, dentro da execução, como arquivo anexo).
2. hPanel › **Arquivos › Gerenciador de arquivos** › `public_html` › **Carregar** o ZIP › **Extrair**.
   Ative **mostrar arquivos ocultos** e confira `.htaccess`, `artisan`, `app`, `public`, `vendor`.
3. Abra `https://seu-dominio`: o instalador aparece. Preencha servidor (✔), nome do portal, banco (passo 2)
   e super admin. Clique em **Instalar o portal**.

## Caminho B: GitHub direto pelo hPanel

1. hPanel › **Avançado › Git** › **Continuar com o GitHub** e autorize (na primeira vez, instale a extensão
   da Hostinger no repositório). Escolha o repositório, o branch `main` e a pasta `public_html`. **Deploy**.
2. Abra o **Terminal SSH** (hPanel › **Avançado › Acesso SSH**, plano Business ou maior) e rode:

```bash
cd ~/domains/SEU-DOMINIO/public_html
composer install --no-dev --optimize-autoloader
```

3. Abra `https://seu-dominio` e conclua o instalador, como no caminho A.
4. Para atualizar depois: **Git › Deploy** de novo (ou **Administração › Atualizações** no painel do
   portal, que não precisa de SSH). Se a atualização trouxer bibliotecas novas, rode o `composer install`
   outra vez.

## O que é automático e o que você faz à mão

| Item | Pacote (A) | Git do hPanel (B) | SSH + `instalar.sh --cpanel` (C) |
|---|---|---|---|
| Arquivos no servidor | você envia o ZIP | automático | `git clone` |
| Pasta `vendor/` | já vem no ZIP | **Composer por SSH** | **Composer por SSH** |
| Banco de dados | **você cria no hPanel** | **você cria no hPanel** | **você cria no hPanel** (o script só cria banco em cPanel com UAPI) |
| Permissões, `.htaccess`, `.env` | instalador do navegador | instalador do navegador | script faz |
| Cron | você cria no hPanel | você cria no hPanel | o script tenta; se não gravar, ele mostra a linha para colar no hPanel |
| https | hPanel (SSL grátis) | hPanel (SSL grátis) | hPanel (o script avisa que não consegue acionar) |

## Caminho C: SSH com git clone

```bash
cd ~/domains/SEU-DOMINIO
git clone https://github.com/SEU-USUARIO/SEU-REPOSITORIO.git portal   # repositório privado: use um token do GitHub
cd portal && composer install --no-dev --optimize-autoloader
bash instalar.sh --cpanel        # confere o PHP, ajusta permissões e .env; avisa o que ficou para fazer no hPanel
```

Depois aponte o domínio para a pasta `portal/public` (hPanel › **Websites › Gerenciar › Avançado**), ou
copie o conteúdo conforme o guia do cPanel. Conclua pelo instalador no navegador.

## Cron (fila, newsletter, estatísticas)

hPanel › **Avançado › Cron Jobs** › **Uma vez por minuto**, comando (troque `u123456789` e o domínio):

```
/usr/bin/php /home/u123456789/domains/SEU-DOMINIO/public_html/artisan schedule:run >> /dev/null 2>&1
```

A tela **Administração › Sistema** mostra a linha certa para o seu servidor.

## Depois de instalar: trazer o site antigo

Entre como super admin › **Importar matérias** › quadro **Importar o site antigo de uma vez**: escolha o
`.sql` e o `.zip` do site antigo e clique em **Executar importação**. O envio é em partes e retomável.
Veja [Migração](../migracao.md).

## Se algo der errado (voltar atrás)

| Situação | O que fazer |
|---|---|
| O instalador deu erro | Corrija o que ele mostra (✘) e rode de novo; nada foi apagado. |
| O portal novo não ficou bom | hPanel › **Arquivos › Backups** › **Restaurar site** (arquivos e banco do backup do passo "Antes de tudo"). |
| Uma atualização quebrou algo | **Administração › Atualizações › Desfazer** (usa o backup automático da atualização). |
| Só o visual ficou estranho | **Administração › Sistema › Limpar caches**: limpa só o temporário; matérias e fotos não são tocadas. |

## Problemas comuns

| Sintoma | Solução |
|---|---|
| "Your PHP version does not satisfy..." | O PHP do domínio é antigo: passo 1. No SSH, o `php` pode ser outro: use `/opt/alt/php83/usr/bin/php` ou o caminho que o hPanel mostrar. |
| Erro 500 | Permissões de `storage/`, `bootstrap/cache/` e `public/uploads/` (755/775). O motivo está em `storage/logs/`. |
| Tela sem estilo | O `.htaccess` não foi extraído: mostre os arquivos ocultos. |
| Envio do backup para em 100% ou "Too Many Attempts" | Atualize o portal para a versão 1.6.1 ou mais nova (**Administração › Atualizações**). |
| Limite do GitHub na atualização | Aguarde alguns minutos ou envie o ZIP da versão pelo Gerenciador de arquivos (guia de [atualizações](../atualizacoes.md)). |

Fontes: [Git no hPanel](https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/),
[Laravel na Hostinger](https://www.hostinger.com/support/6152127-how-to-deploy-laravel-8-at-hostinger/).
