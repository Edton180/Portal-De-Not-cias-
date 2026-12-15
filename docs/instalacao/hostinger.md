# Instalar na Hostinger (hPanel), direto do GitHub ou pelo pacote

Guia passo a passo para quem nunca instalou um site. Leva de 20 a 40 minutos.

[← Voltar para o início](README.md) · Leia antes: [Antes de começar](antes-de-comecar.md)

## Antes de tudo: segurança do que já existe

1. **Gere um backup novo** em hPanel › **Arquivos › Backups** (abas **Gerenciar backups**, **Restaurar e baixar**
   e **Histórico de restauração**) e espere terminar. A Hostinger faz backups automáticos (semanais, ou diários
   nos planos maiores) e deixa criar backups manuais: a ajuda da Hostinger diz que dá para criar **um a cada 24 horas** e,
   em outra página, que a ferramenta de backup manual é para planos Business ou maiores; se o botão não aparecer no seu plano, baixe o backup automático mais recente. Na aba **Restaurar e baixar** dá para restaurar
   o **site inteiro** (arquivos e banco), **só os arquivos** ou **só o banco**. **Restaurar substitui** o que está
   no ar agora ([ajuda da Hostinger](https://docs.hostinger.com/websites/backups)).
2. Se já há um site no ar, **não instale por cima**. Use o guia
   [Trocar o site antigo](../trocar-site-antigo-hostinger.md): ele monta o portal num endereço provisório,
   testa e só depois faz a troca.
3. Baixe o backup (arquivos e `.sql`) para o seu computador ou Google Drive. É a sua volta, se algo der errado.

## Qual caminho escolher

| Caminho | Quando usar | Precisa de SSH? |
|---|---|---|
| **A. Pacote pronto (recomendado)** | Qualquer plano. Já traz a pasta `vendor/`. | Não |
| **B. Git do hPanel, branch `hospedagem`** | Quer puxar direto do GitHub, sem baixar nem enviar ZIP. | Não |
| **C. Terminal (SSH) com `git clone`** | Quer controle total pela linha de comando. | Sim |

> **Como o Git do hPanel funciona (documentação oficial):** ele puxa os arquivos do repositório para a pasta
> escolhida (padrão `public_html`) e **não roda nenhuma etapa de build**: os arquivos que estão no repositório
> são os que vão ao ar ([docs.hostinger.com/websites/git](https://docs.hostinger.com/websites/git)). Ele também
> **não cria banco de dados**. Como a pasta `vendor/` (bibliotecas do Composer) não fica na branch principal do
> GitHub, este projeto publica sozinho um branch chamado **`hospedagem`** com o pacote completo (com `vendor/`),
> atualizado a cada versão que entra na `main`. É esse branch que o hPanel deve puxar.
>
> **Pasta do site:** na Hostinger a pasta raiz do site **não pode ser trocada** nos planos Web e Cloud; ela é
> sempre `public_html` ([ajuda da Hostinger](https://www.hostinger.com/support/1583494-what-is-the-path-to-your-website-s-root-home-directory-and-how-to-change-it-in-hostinger/)).
> Por isso o portal traz um `.htaccess` na raiz que encaminha tudo para a pasta `public/` e bloqueia o resto
> (`.env`, `storage`, `vendor`). Instale o portal **dentro de `public_html`**, não numa subpasta.

## Passos comuns aos três caminhos

### 1. PHP 8.3 ou mais novo
hPanel › **Websites › Gerenciar › Configuração do PHP** › escolha **PHP 8.3** (ou superior). Em **Extensões**,
confirme `gd`, `zip`, `fileinfo`, `pdo_mysql`, `mbstring`, `curl`. A aba **Opções do PHP** guarda os limites.
Nos planos Web da Hostinger os limites já vêm altos (envio e POST de 1024 MB ou mais, tempo de execução de
360 s, segundo a [tabela da Hostinger](https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/)),
então normalmente não precisa mudar nada. O envio do backup do site antigo é feito em partes, e funciona mesmo
com limites menores; a tela **Administração › Sistema** mostra a conferência deste servidor.

> **O PHP do SSH e do cron pode ser diferente do PHP do site.** Se o `php -v` do Terminal mostrar versão menor
> que 8.3, use o caminho completo `/opt/alt/php83/usr/bin/php` (rode `ls /opt/alt` para ver as versões) ou, na
> sessão, `export PATH="/opt/alt/php83/usr/bin:$PATH"`.

### 2. Banco de dados
hPanel › **Bancos de dados › Gerenciamento**: crie banco, usuário e senha forte. Anote os três (o nome vem
com o prefixo `u123456789_`). Servidor: `localhost`.

### 3. https (cadeado)
hPanel › **Segurança › SSL**: **Instalar** o SSL grátis do domínio (Let's Encrypt; a Hostinger **renova
sozinha**, a cada ~90 dias) e ligue **Forçar HTTPS**. Se mostrar "não instalado", espere de 15 a 30 minutos
depois de apontar o domínio e tente de novo. Depois, em
**Configurações › Domínio e e-mail** do portal, marque **Forçar https**. A tela **Monitoramento** mostra a
data de vencimento e avisa se faltar menos de 14 dias.

## Caminho A: pacote pronto

1. No GitHub do projeto, abra **Releases** e baixe `portal-de-noticias.zip` da versão mais nova (o pacote
   também aparece em **Actions**, dentro da execução, como arquivo anexo).
2. hPanel › **Arquivos › Gerenciador de arquivos** › `public_html` › **Carregar** o ZIP › **Extrair**.
   Ative **mostrar arquivos ocultos** e confira `.htaccess`, `artisan`, `app`, `public`, `vendor`.
3. Abra `https://seu-dominio`: o instalador aparece. Preencha servidor (✔), nome do portal, banco (passo 2)
   e super admin. Clique em **Instalar o portal**.

## Caminho B: GitHub direto pelo hPanel (branch `hospedagem`)

1. hPanel › **Websites › Gerenciar › Avançado › Git** (ou **Implantar do GitHub** na lista de sites) ›
   **Continuar com o GitHub** e autorize. Na primeira vez, instale a extensão da Hostinger no repositório (a
   Hostinger permite escolher só os repositórios que ela pode ver, inclusive privados).
2. Escolha o repositório, o **branch `hospedagem`** e a pasta `public_html` (a pasta precisa estar vazia ou só com
   o arquivo padrão da Hostinger: apague-o antes) e clique em **Implantar**.
3. Abra `https://seu-dominio`. O instalador do portal aparece: banco (passo 2), nome do portal e super admin.
4. **Depois de instalar, desligue o "Auto-deployment"** (lista ao lado do repositório conectado). A Hostinger
   informa que cada implantação *substitui os arquivos da pasta* e não diz se apaga o que não está no repositório
   (como o `.env`, a pasta `public/uploads` e `storage/`). Para não arriscar, atualize o portal pelo próprio painel
   (**Administração › Atualizações**), que troca só os arquivos da versão e guarda seu banco, `.env` e fotos.
   Se quiser deixar o auto-deploy ligado, **teste antes** num site novo e confira se o `.env` continua lá.
5. O branch `hospedagem` é criado pelo GitHub Actions a cada atualização da `main`. Se ele ainda não existir, abra
   **Actions › Testes e pacote para instalação › Run workflow** no GitHub.

> Também é possível usar o fluxo antigo por SSH (chave de implantação e webhook), mas a própria Hostinger diz que
> ele existe só para sites que já o usam.

## O que é automático e o que você faz à mão

| Item | Pacote (A) | Git do hPanel (B) | SSH + `instalar.sh --cpanel` (C) |
|---|---|---|---|
| Arquivos no servidor | você envia o ZIP | o hPanel puxa do GitHub | `git clone` |
| Pasta `vendor/` | já vem no ZIP | já vem no branch `hospedagem` | **Composer por SSH** |
| Banco de dados | **você cria no hPanel** | **você cria no hPanel** | **você cria no hPanel** (o script só cria banco em cPanel com UAPI) |
| Permissões, `.htaccess`, `.env` | instalador do navegador | instalador do navegador | script faz |
| Cron | você cria no hPanel | você cria no hPanel | o script tenta; se não gravar, ele mostra a linha para colar no hPanel |
| https | hPanel (SSL grátis) | hPanel (SSL grátis) | hPanel (o script avisa que não consegue acionar) |

## Caminho C: SSH com git clone

A pasta do site é sempre `public_html`. Para clonar nela, a pasta precisa estar vazia (apague o arquivo padrão
da Hostinger). O branch `hospedagem` já traz o `vendor/`, então não precisa de Composer:

```bash
cd ~/domains/SEU-DOMINIO/public_html
export PATH="/opt/alt/php83/usr/bin:$PATH"   # PHP 8.3 no terminal
git clone --branch hospedagem --depth 1 https://github.com/SEU-USUARIO/SEU-REPOSITORIO.git .   # repositório privado: use um token do GitHub
bash instalar.sh --cpanel        # confere o PHP, ajusta permissões e .env; avisa o que ficou para fazer no hPanel
```

Se preferir o branch `main` (sem `vendor/`), rode depois `composer2 install --no-dev --optimize-autoloader`
(na Hostinger o `composer` sozinho pode ser o Composer 1). Conclua pelo instalador no navegador.

## Cron (fila, newsletter, backup automático, estatísticas)

hPanel › **Avançado › Cron Jobs** › **Personalizado**, a cada minuto. O campo do comando da Hostinger **não aceita
símbolos como `>>`, `&&` ou `2>&1`**, então cole só isto (troque `u123456789` e o domínio; a tela
**Administração › Sistema** mostra a linha pronta para o seu servidor):

```
/opt/alt/php83/usr/bin/php /home/u123456789/domains/SEU-DOMINIO/public_html/artisan schedule:run
```

A própria Hostinger usa `/usr/bin/php` nos exemplos de Laravel; se o `php -v` desse caminho mostrar versão menor
que 8.3, fique com o caminho `/opt/alt/php83/usr/bin/php`. Se precisar de redirecionamento, a Hostinger manda criar um arquivo `.sh` com o comando dentro e agendar o `.sh`
(veja a [ajuda da Hostinger](https://www.hostinger.com/support/5646919-how-to-set-up-a-cron-job-with-special-characters-at-hostinger/)).
Se a pasta do portal não for `public_html` (caminho C), troque o caminho do `artisan`.

## Limites da hospedagem que importam na importação

| Limite | O que significa | O que fazer |
|---|---|---|
| **Inodes** (arquivos e pastas): 200 mil (Web Single), 400 mil (Premium), 600 mil (Business) | Cada foto do portal vira vários arquivos (tamanhos). Um site com 15 mil fotos pode passar de 60 mil arquivos. Ao estourar, o envio falha mesmo com disco livre. | Confira em hPanel › **Detalhes** do plano. Depois de importar, **apague o `.zip` e a pasta do site antigo** do servidor (o painel já apaga o arquivo enviado). |
| **Processos simultâneos** (erro 508) | Muitos acessos juntos com a importação rodando. | Importe fora do horário de pico; o envio é em partes e continua de onde parou. |
| **phpMyAdmin**: 256 MB por arquivo `.sql` | Só vale se você importar o banco pelo phpMyAdmin. | Pelo painel do portal não há esse limite. Pelo SSH: `mariadb -u USUARIO -p BANCO < arquivo.sql`. |
| **Funções do PHP desativadas** (como `exec`, `shell_exec`, `symlink`, `popen`) | A Hostinger desliga por segurança. | O portal confere antes de usar e funciona sem elas. A tela **Sistema** lista as desativadas. |

## Depois de instalar: trazer o site antigo

Entre como super admin › **Importar matérias** › quadro **Importar o site antigo de uma vez**: escolha o
`.sql` e o `.zip` do site antigo e clique em **Executar importação**. O envio é em partes e retomável.
Veja [Migração](../migracao.md).

## Mudando de outra hospedagem para a Hostinger

A Hostinger oferece migração gratuita para sites de outra empresa (WordPress ou cPanel; para outros sistemas,
você manda os arquivos e o `.sql`) em hPanel › **Websites › Migrações**, e aceita enviar um arquivo
(`.zip`, `.tar.gz`, `.7z` e outros) mais o banco (`.sql`, `.sql.gz`) ao **adicionar o site**
([migração](https://docs.hostinger.com/websites/migrate-website), [enviar backup](https://www.hostinger.com/support/how-to-upload-a-website-from-backups/)).
Para o **portal**, o caminho mais seguro é instalar o portal limpo (caminho A, B ou C) e trazer o conteúdo pelo
painel (**Importar matérias**) ou restaurar um **backup do próprio portal** (**Administração › Backups**).
Com as duas pontas à mão (arquivos e banco), se você restaurar um backup da Hostinger ele volta o site ao estado
do backup; ele não converte um site antigo em portal.

## Se algo der errado (voltar atrás)

| Situação | O que fazer |
|---|---|
| O instalador deu erro | Corrija o que ele mostra (✘) e rode de novo; nada foi apagado. |
| O portal novo não ficou bom | hPanel › **Arquivos › Backups** › **Restaurar site** (arquivos e banco do backup do passo "Antes de tudo"). |
| Uma atualização quebrou algo | **Administração › Atualizações › Desfazer** (usa o backup automático da atualização). |
| Só o visual ficou estranho | **Administração › Sistema › Limpar caches**: limpa só o temporário; matérias e fotos não são tocadas. |

## Problemas comuns

- **Erro 403 ao enviar arquivos ou ao abrir o site** — no hPanel, **Desempenho › CDN**: desligue o CDN para testar ou baixe o
  nível de segurança. Se não resolver, use **Segurança › Corrigir propriedade de arquivos** (redefine as permissões).
- **Envio lento ou travado no Gerenciador de Arquivos** — envie por FTP ou SSH. Para o banco acima de 256 MB (limite do
  phpMyAdmin), use o SSH. Se o `.sql.gz` falhar, descompacte para `.sql` e tente de novo.

| Sintoma | Solução |
|---|---|
| "Your PHP version does not satisfy..." | O PHP do domínio é antigo: passo 1. No SSH, o `php` pode ser outro: use `/opt/alt/php83/usr/bin/php` ou o caminho que o hPanel mostrar. |
| Erro 500 | Permissões de `storage/`, `bootstrap/cache/` e `public/uploads/` (755/775). O motivo está em `storage/logs/`. |
| Tela sem estilo | O `.htaccess` não foi extraído: mostre os arquivos ocultos. |
| Envio do backup para em 100% ou "Too Many Attempts" | Atualize o portal para a versão 1.6.1 ou mais nova (**Administração › Atualizações**). |
| Tela branca ou erro 500 e você não sabe o motivo | hPanel › **Configuração do PHP › Opções do PHP**: marque **logErrors** (e **displayErrors** só enquanto testa). O log fica em `.logs/error_log` na sua pasta, e o do portal em `storage/logs/`. Com o PHP errado, troque a versão e teste de novo ([ajuda da Hostinger](https://www.hostinger.com/support/1583187-how-to-fix-500-internal-server-error-at-hostinger/)). |
| Erro 508 ou "limites do plano atingidos" | O plano chegou no limite de CPU, memória ou processos: a Hostinger mostra o aviso no cartão do plano. Rode a importação fora do horário de pico ou suba de plano ([ajuda](https://support.hostinger.com/en/articles/1583532-resource-limit-is-reached)). |
| Erro 429 | Proteção de limite de requisições da Hostinger: aguarde alguns minutos e continue; o envio do backup espera e retoma sozinho. |
| Limite do GitHub na atualização | Aguarde alguns minutos ou envie o ZIP da versão pelo Gerenciador de arquivos (guia de [atualizações](../atualizacoes.md)). |

Fontes: [Git no hPanel](https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/),
[Laravel na Hostinger](https://www.hostinger.com/support/6152127-how-to-deploy-laravel-8-at-hostinger/).
